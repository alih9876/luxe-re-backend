<?php

namespace Botble\RealEstate\Imports;

use Botble\RealEstate\Models\DldTransaction;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Throwable;

class DldTransactionImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnError, WithBatchInserts
{
    use SkipsErrors;

    private int $importedCount = 0;
    private int $failedCount = 0;
    private int $skippedCount = 0;
    private array $rowErrors = [];

    public function model(array $row)
    {
        try {
            if($this->importedCount == 2){
              
            }
            $data = $this->prepareTransactionData($row);
          
            if (empty($data['transaction_number']) || empty($data['instance_date'])) {
                $this->failedCount++;
                return null;
            }
             
            // Check if transaction number already exists
            $exists = DldTransaction::where('transaction_number', $data['transaction_number'])->exists();

            if ($exists) {
                // Increment skipped count and skip insert
                $this->skippedCount++;
                return null;
            }

            // Save directly using Eloquent
            DldTransaction::create($data); 

            $this->importedCount++;

           
             
        } catch (Throwable $e) {
            $this->failedCount++;
            $txnNumber = isset($row['TRANSACTION_NUMBER']) ? $row['TRANSACTION_NUMBER'] : 'unknown';
            $this->rowErrors[] = "Error in transaction {$txnNumber}: " . $e->getMessage();
            return null;
        }
    }

    public function rules(): array
    {
        return []; // Add validation if required
    }

    public function batchSize(): int
    {
        return 500; // Batch insert for better performance
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    public function getFailedCount(): int
    {
        return $this->failedCount;
    }

     public function getSkippedCount(): int
    {
        return $this->skippedCount;
    }


    public function getErrors(): array
    {
        return $this->rowErrors;
    }

    private function prepareTransactionData(array $record): array
    {
    
        // Convert all CSV headers to lowercase for consistent mapping
        $record = array_change_key_case($record, CASE_LOWER);
      
         return [
            'transaction_number' => $this->cleanString(isset($record['transaction_number']) ? $record['transaction_number'] : null),
            'instance_date' => $this->parseDateTime(isset($record['instance_date']) ? $record['instance_date'] : null),
            'group_en' => $this->cleanString(isset($record['group_en']) ? $record['group_en'] : null),
            'procedure_en' => $this->cleanString(isset($record['procedure_en']) ? $record['procedure_en'] : null),
            'is_offplan_en' => $this->cleanString(isset($record['is_offplan_en']) ? $record['is_offplan_en'] : null),
            'is_free_hold_en' => $this->cleanString(isset($record['is_free_hold_en']) ? $record['is_free_hold_en'] : null),
            'usage_en' => $this->cleanString(isset($record['usage_en']) ? $record['usage_en'] : null),
            'area_en' => $this->cleanString(isset($record['area_en']) ? $record['area_en'] : null),
            'prop_type_en' => $this->cleanString(isset($record['prop_type_en']) ? $record['prop_type_en'] : null),
            'prop_sb_type_en' => $this->cleanString(isset($record['prop_sb_type_en']) ? $record['prop_sb_type_en'] : null),
            'trans_value' => $this->parseNumeric(isset($record['trans_value']) ? $record['trans_value'] : null),
            'procedure_area' => $this->parseNumeric(isset($record['procedure_area']) ? $record['procedure_area'] : null),
            'actual_area' => $this->parseNumeric(isset($record['actual_area']) ? $record['actual_area'] : null),
            'rooms_en' => $this->cleanString(isset($record['rooms_en']) ? $record['rooms_en'] : null),
            'parking' => $this->cleanString(isset($record['parking']) ? $record['parking'] : null),
            'nearest_metro_en' => $this->cleanString(isset($record['nearest_metro_en']) ? $record['nearest_metro_en'] : null),
            'nearest_mall_en' => $this->cleanString(isset($record['nearest_mall_en']) ? $record['nearest_mall_en'] : null),
            'nearest_landmark_en' => $this->cleanString(isset($record['nearest_landmark_en']) ? $record['nearest_landmark_en'] : null),
            'total_buyer' => $this->parseInteger(isset($record['total_buyer']) ? $record['total_buyer'] : 0),
            'total_seller' => $this->parseInteger(isset($record['total_seller']) ? $record['total_seller'] : 0),
            'master_project_en' => $this->cleanString(isset($record['master_project_en']) ? $record['master_project_en'] : null),
            'project_en' => $this->cleanString(isset($record['project_en']) ? $record['project_en'] : null),
        ];
    }

    private function cleanString($value)
    {
       
        if (is_null($value)) return null;
        $value = trim($value, "\"' ");
        return empty($value) ? null : $value;
    }

    private function parseDateTime($value)
    {
        if (empty($value)) return null;

        try {
            $timestamp = strtotime($value);
            return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    private function parseNumeric($value)
    {
        if (empty($value)) return null;
        $value = preg_replace('/[^\d.]/', '', $value);
        return empty($value) ? null : (float) $value;
    }

    private function parseInteger($value)
    {
        if (empty($value)) return 0;
        $value = preg_replace('/[^\d]/', '', $value);
        return empty($value) ? 0 : (int) $value;
    }
}