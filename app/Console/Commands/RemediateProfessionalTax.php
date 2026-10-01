<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Employee;
use App\Models\EmployeeSalary;
use App\Models\SalaryGroup;
use App\Models\ESStatutory;

use App\Models\Payroll;
use App\Models\PayrollEmployee;
use App\Models\PayrollEmployeeBreakup;
use App\Models\StatutoryComplianceCondition;

class RemediateProfessionalTax extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'salary:remediate-pt';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remediate missing Professional Tax statutory links and update affected payroll records';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting Professional Tax Data Remediation...');
        $fixedSalaries = 0;
        $fixedPayrolls = 0;

        foreach (Employee::all() as $emp) {
            $es = EmployeeSalary::where('employee_id', $emp->id)->orderBy('effective_from', 'desc')->first();
            if (!$es) continue;

            $sg = SalaryGroup::find($es->salary_group_id);
            if (!$sg) continue;

            // Check if PT is in employee salary group
            $hasPTInGroup = $sg->statutories()->where('statutory_compliances.id', 3)->exists();
            if (!$hasPTInGroup) continue;

            // Check if employee already has PT in es_statutories
            $hasPTInES = ESStatutory::where('employee_salary_id', $es->id)->where('statutory_compliance_id', 3)->exists();

            // Determine target condition ID for Maharashtra
            $targetCondId = null;
            if ($emp->gender == 'Female' && $es->gross_pay > 25000) {
                $targetCondId = 8;
            } elseif ($emp->gender == 'Male' && $es->gross_pay > 10000) {
                $targetCondId = 6;
            } elseif ($emp->gender == 'Male' && $es->gross_pay >= 7501 && $es->gross_pay <= 10000) {
                $targetCondId = 5;
            }

            if ($targetCondId && !$hasPTInES) {
                $this->line("Fixing Salary Link for {$emp->employee_code} ({$emp->first_name} {$emp->last_name}) | SalaryID: {$es->id} | Target Condition: {$targetCondId}");
                ESStatutory::create([
                    'employee_salary_id' => $es->id,
                    'salary_group_id' => $es->salary_group_id,
                    'statutory_compliance_id' => 3,
                    'statutory_compliance_condition_id' => $targetCondId,
                ]);
                $fixedSalaries++;
            }

            // Also check if any existing payroll has this employee without PT deduction
            if ($targetCondId) {
                $cond = StatutoryComplianceCondition::find($targetCondId);
                $payrollEmployees = PayrollEmployee::where('employee_id', $emp->id)->get();
                foreach ($payrollEmployees as $pe) {
                    $hasPTBreakup = PayrollEmployeeBreakup::where('payroll_employee_id', $pe->id)
                        ->where('name_in_payslip', 'Professional Tax')
                        ->exists();

                    $meetsThreshold = ($pe->gross_salary >= ($cond->min_salary ?: 0)) || ($pe->gross_pay >= ($cond->min_salary ?: 0));
                    if (!$hasPTBreakup && $meetsThreshold && $pe->gross_salary > 0) {
                        $payroll = Payroll::find($pe->payroll_id);
                        $month = $payroll ? (int)date('n', strtotime($payroll->from)) : (int)date('n');
                        
                        // Calculate PT amount based on condition CSV
                        $ptAmount = 200;
                        if ($cond && $cond->calculation === 'CSV' && $cond->employee_contribution) {
                            $vals = explode(',', $cond->employee_contribution);
                            $ptAmount = isset($vals[$month - 1]) ? (float)$vals[$month - 1] : 200;
                        } elseif ($cond && $cond->calculation === 'Flat') {
                            $ptAmount = (float)$cond->employee_contribution;
                        }

                        $this->line("Fixing Payroll ID {$pe->payroll_id} for {$emp->first_name} {$emp->last_name} | Adding PT ₹{$ptAmount}");

                        PayrollEmployeeBreakup::create([
                            'payroll_employee_id' => $pe->id,
                            'name_in_payslip' => 'Professional Tax',
                            'standard_amount' => 0,
                            'actual_payable_amount' => $ptAmount,
                            'employer_contribution_amount' => 0,
                            'breakupable_id' => $targetCondId,
                            'breakupable_type' => 'App\Models\StatutoryComplianceCondition',
                        ]);

                        $pe->gross_deduction += $ptAmount;
                        $pe->net_payable_amount = $pe->gross_salary - $pe->gross_deduction;
                        $pe->save();

                        if ($payroll) {
                            $payroll->gross_deduction += $ptAmount;
                            $payroll->net_payable_amount = $payroll->gross_salary - $payroll->gross_deduction;
                            $payroll->save();
                        }

                        $fixedPayrolls++;
                    }
                }
            }
        }

        $this->info("Remediation completed. Salary links fixed: {$fixedSalaries} | Payroll records fixed: {$fixedPayrolls}");
        return Command::SUCCESS;
    }
}
