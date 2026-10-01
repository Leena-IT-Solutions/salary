<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\EmployeeSalary;
use App\Models\SalaryGroup;
use App\Models\ESStatutory;

use App\Models\Employee;

class EmployeeSalaryController extends Controller
{
    public function salary_group($id){
        return SalaryGroup::with(['earnings','services','reimbursements','statutories.statutory_compliance_conditions'])->find($id);
    }

    public function fetch(Request $request, $id){
        $by = 'id';
        $order = 'desc';
        $key = null;
        $value = null;

        $by = isset($request->by) ? $request->by : $by;
        $order = isset($request->order) ? $request->order : $order;
        $key = isset($request->key) ? $request->key : $key;
        $value = isset($request->value) ? $request->value : $value;

        $items = EmployeeSalary::where('employee_id', $id)->orderBy($by, $order);
        if($key != null && $value != null){
            $items = $items->where($key, 'LIKE', '%'.$value.'%');
        }
        return $items->simplePaginate(25);
    }

    public function save(Request $request){
        $statutories = $request->statutories;
        $request->request->remove('statutories');
        $employee_salary_id = null;
        $es = null;
        if(isset($request->id)){
            $employee_salary_id = $request->id;
            EmployeeSalary::find($request->id)->update($request->all());
            $es = EmployeeSalary::find($request->id);
        } else {
            $es = EmployeeSalary::create($request->all());
            $employee_salary_id = $es->id;
        }

        ESStatutory::where('employee_salary_id', $employee_salary_id)->delete();

        if (is_array($statutories)) {
            foreach($statutories as $s){
                if(!empty($s["is"]) && !empty($s["is_id"])){
                    $data = [
                        "employee_salary_id" => $employee_salary_id,
                        "salary_group_id" => $request->salary_group_id,
                        "statutory_compliance_id" => $s["id"],
                        "statutory_compliance_condition_id" => $s["is_id"]
                    ];
                    ESStatutory::create($data);
                }
            }
        }

        // Server-Side Safety Net: Ensure all statutory compliances assigned to the salary group are attached if employee qualifies
        $employee = Employee::with('employee_work_location.work_location')->find($es->employee_id);
        $salaryGroup = SalaryGroup::with('statutories.statutory_compliance_conditions')->find($request->salary_group_id);
        if ($employee && $salaryGroup) {
            $workLocationState = $employee->employee_work_location->work_location->state ?? 'Maharashtra';
            foreach ($salaryGroup->statutories as $compliance) {
                $alreadyLinked = ESStatutory::where('employee_salary_id', $employee_salary_id)
                    ->where('statutory_compliance_id', $compliance->id)
                    ->exists();

                if (!$alreadyLinked && $compliance->is_active && $compliance->is_part_of_salary) {
                    foreach ($compliance->statutory_compliance_conditions as $cond) {
                        if (!$cond->is_active) continue;
                        if ($cond->gender !== 'All' && $cond->gender !== $employee->gender) continue;
                        if ($cond->state !== 'All' && strtolower(trim($cond->state)) !== strtolower(trim($workLocationState))) continue;
                        if (empty($cond->employee_contribution) && empty($cond->employer_contribution)) continue;

                        $salaryAmount = 0;
                        if ($cond->salary_type === 'Basic Pay') $salaryAmount = $es->basic_pay;
                        elseif ($cond->salary_type === 'CTC') $salaryAmount = $es->ctc;
                        elseif ($cond->salary_type === 'Gross Pay') $salaryAmount = $es->gross_pay;

                        $min = $cond->min_salary ?: 0;
                        $max = $cond->max_salary ?: 0;

                        if ($salaryAmount >= $min && ($max == 0 || $salaryAmount <= $max)) {
                            ESStatutory::create([
                                'employee_salary_id' => $employee_salary_id,
                                'salary_group_id' => $request->salary_group_id,
                                'statutory_compliance_id' => $compliance->id,
                                'statutory_compliance_condition_id' => $cond->id,
                            ]);
                            break;
                        }
                    }
                }
            }
        }

        return $employee_salary_id;
    }

    public function delete(Request $request){
        return EmployeeSalary::find($request->id)->delete();
    }
}
