<?php

declare(strict_types=1);

namespace App\Actions\Patients;

use App\Enums\Sex;
use App\Models\Patient;
use App\Services\AuditLogger;
use App\Services\PatientIdentifierHasher;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class ImportPatientsFromCsv
{
    private const int MAX_RECORD_BYTES = 1_048_576;

    /**
     * @param  Closure(int, string): void  $reportFailure
     * @return array{read:int, eligible:int, created:int, duplicates:int, failed:int}
     */
    public function import(
        string $path,
        bool $dryRun,
        int $chunkSize,
        Closure $reportFailure,
    ): array {
        if ($chunkSize < 1 || $chunkSize > 2000) {
            throw new InvalidArgumentException('Ukuran potongan harus antara 1 dan 2000 baris.');
        }

        $stream = @fopen($path, 'rb');
        if (! is_resource($stream)) {
            throw new InvalidArgumentException('Berkas CSV tidak dapat dibuka.');
        }

        try {
            $header = fgetcsv($stream, self::MAX_RECORD_BYTES, ',', '"', '');
            if (! is_array($header)) {
                throw new InvalidArgumentException('Berkas CSV kosong atau tidak dapat dibaca.');
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? (string) $header[0];
            $header = array_map(static fn (mixed $field): string => trim((string) $field), $header);
            if ($header !== ['full_name', 'birth_date', 'sex', 'phone', 'nik']) {
                throw new InvalidArgumentException('Kolom CSV harus berurutan: full_name,birth_date,sex,phone,nik.');
            }

            $totals = ['read' => 0, 'eligible' => 0, 'created' => 0, 'duplicates' => 0, 'failed' => 0];
            $seenNiks = [];
            $seenNameBirthDates = [];
            $batch = [];
            $recordNumber = 1;

            while (($row = fgetcsv($stream, self::MAX_RECORD_BYTES, ',', '"', '')) !== false) {
                $recordNumber++;
                if ($row === [null]) {
                    continue;
                }

                $batch[] = ['number' => $recordNumber, 'row' => $row];
                if (count($batch) >= $chunkSize) {
                    $this->processBatch($batch, $dryRun, $totals, $seenNiks, $seenNameBirthDates, $reportFailure);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                $this->processBatch($batch, $dryRun, $totals, $seenNiks, $seenNameBirthDates, $reportFailure);
            }

            return $totals;
        } finally {
            fclose($stream);
        }
    }

    /**
     * @param  list<array{number:int, row:array<int, string|null>}>  $batch
     * @param  array{read:int, eligible:int, created:int, duplicates:int, failed:int}  $totals
     * @param  array<string, true>  $seenNiks
     * @param  array<string, true>  $seenNameBirthDates
     * @param  Closure(int, string): void  $reportFailure
     */
    private function processBatch(
        array $batch,
        bool $dryRun,
        array &$totals,
        array &$seenNiks,
        array &$seenNameBirthDates,
        Closure $reportFailure,
    ): void {
        foreach ($batch as $record) {
            $totals['read']++;

            try {
                $patientData = $this->validateRow($record['row']);
            } catch (InvalidArgumentException $exception) {
                $totals['failed']++;
                $reportFailure($record['number'], $exception->getMessage());

                continue;
            }

            $nameBirthKey = hash('sha256', $patientData['full_name']."\0".$patientData['birth_date']);
            $duplicateInFile = isset($seenNameBirthDates[$nameBirthKey])
                || ($patientData['nik_hash'] !== null && isset($seenNiks[$patientData['nik_hash']]));

            $seenNameBirthDates[$nameBirthKey] = true;
            if ($patientData['nik_hash'] !== null) {
                $seenNiks[$patientData['nik_hash']] = true;
            }

            if ($duplicateInFile || $this->existsDuplicate($patientData)) {
                $totals['duplicates']++;

                continue;
            }

            $totals['eligible']++;
            if ($dryRun) {
                continue;
            }

            try {
                DB::transaction(function () use ($patientData): void {
                    $patient = Patient::query()->create([
                        'patient_number' => 'P-'.Str::upper(Str::random(18)),
                        'full_name' => $patientData['full_name'],
                        'birth_date' => $patientData['birth_date'],
                        'sex' => $patientData['sex'],
                        'phone' => $patientData['phone'],
                        'phone_hash' => $patientData['phone_hash'],
                        'nik' => $patientData['nik'],
                        'nik_hash' => $patientData['nik_hash'],
                        'consent_at' => null,
                        'verified_at' => null,
                    ]);

                    $this->auditLogger->record('patient.imported', null, $patient);
                }, attempts: 3);

                $totals['created']++;
            } catch (QueryException) {
                $totals['failed']++;
                $reportFailure($record['number'], 'data tidak dapat disimpan karena konflik basis data.');
            } catch (Throwable) {
                $totals['failed']++;
                $reportFailure($record['number'], 'data tidak dapat disimpan karena terjadi kesalahan.');
            }
        }
    }

    /** @param array<int, string|null> $row
     * @return array{full_name:string,birth_date:string,sex:Sex|null,phone:string|null,phone_hash:string|null,nik:string|null,nik_hash:string|null}
     */
    private function validateRow(array $row): array
    {
        if (count($row) !== 5) {
            throw new InvalidArgumentException('jumlah kolom tidak sesuai.');
        }

        $values = array_map(static fn (?string $value): string => trim((string) $value), $row);
        foreach ($values as $value) {
            if (! mb_check_encoding($value, 'UTF-8')) {
                throw new InvalidArgumentException('teks harus menggunakan UTF-8.');
            }
        }

        [$rawName, $birthDate, $rawSex, $rawPhone, $rawNik] = $values;
        $fullName = preg_replace('/\s+/u', ' ', $rawName);
        if (! is_string($fullName) || $fullName === '' || mb_strlen($fullName) > 150) {
            throw new InvalidArgumentException('nama wajib diisi dan maksimal 150 karakter.');
        }

        if (! $this->isValidBirthDate($birthDate)) {
            throw new InvalidArgumentException('tanggal lahir harus valid dengan format YYYY-MM-DD dan tidak di masa depan.');
        }

        $sex = $rawSex === '' ? null : Sex::tryFrom($rawSex);
        if ($rawSex !== '' && $sex === null) {
            throw new InvalidArgumentException('jenis kelamin harus female, male, atau kosong.');
        }

        try {
            $phone = $this->hasher->normalizePhone($rawPhone);
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException('nomor telepon tidak valid.');
        }

        try {
            $nik = $this->hasher->normalizeNik($rawNik);
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException('NIK harus berisi 16 digit atau kosong.');
        }

        return [
            'full_name' => $fullName,
            'birth_date' => $birthDate,
            'sex' => $sex,
            'phone' => $phone,
            'phone_hash' => $this->hasher->phoneHash($phone),
            'nik' => $nik,
            'nik_hash' => $this->hasher->nikHash($nik),
        ];
    }

    private function isValidBirthDate(string $date): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1) {
            return false;
        }

        $year = (int) $parts[1];
        $month = (int) $parts[2];
        $day = (int) $parts[3];

        return checkdate($month, $day, $year) && $date <= now('Asia/Jakarta')->toDateString();
    }

    /**
     * @param  array{full_name:string,birth_date:string,sex:Sex|null,phone:string|null,phone_hash:string|null,nik:string|null,nik_hash:string|null}  $patientData
     */
    private function existsDuplicate(array $patientData): bool
    {
        return Patient::withTrashed()
            ->where(function (Builder $query) use ($patientData): void {
                if ($patientData['nik_hash'] !== null) {
                    $query->where('nik_hash', $patientData['nik_hash'])
                        ->orWhere(function (Builder $nameQuery) use ($patientData): void {
                            $nameQuery->where('full_name', $patientData['full_name'])
                                ->where('birth_date', $patientData['birth_date']);
                        });

                    return;
                }

                $query->where('full_name', $patientData['full_name'])
                    ->where('birth_date', $patientData['birth_date']);
            })
            ->exists();
    }

    private readonly PatientIdentifierHasher $hasher;

    private readonly AuditLogger $auditLogger;

    public function __construct(PatientIdentifierHasher $hasher, AuditLogger $auditLogger)
    {
        $this->hasher = $hasher;
        $this->auditLogger = $auditLogger;
    }
}
