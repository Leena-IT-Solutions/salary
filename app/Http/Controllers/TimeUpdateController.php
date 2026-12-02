<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TimeUpdate;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Http\Controllers\AttendanceMachineController;

class TimeUpdateController extends Controller
{
    public function time_update(){
        return view("approvals.time_update");
    }

    public function fetch(Request $request){
        $by = $request->get('by', 'id');
        $order = $request->get('order', 'desc');
        $search = $request->get('value');

        $query = TimeUpdate::with('employee')->whereHas('employee')->orderBy($by, $order);

        if($search){
            $query->where(function($q) use ($search) {
                $q->where('reason', 'LIKE', "%$search%")
                  ->orWhere('on_date', 'LIKE', "%$search%")
                  ->orWhere('status', 'LIKE', "%$search%")
                  ->orWhereHas('employee', function($eq) use ($search) {
                      $eq->where('first_name', 'LIKE', "%$search%")
                         ->orWhere('last_name', 'LIKE', "%$search%")
                         ->orWhere('employee_code', 'LIKE', "%$search%")
                         ->orWhere('email', 'LIKE', "%$search%")
                         ->orWhere('phone', 'LIKE', "%$search%");
                  });
            });
        }

        return $query->simplePaginate(25);
    }

    public function add(Request $request){
        $request->validate([
            'employee_id' => 'required',
            'on_date' => 'required|date',
            'in_time' => 'required',
            'out_time' => 'required',
        ]);

        $input = $request->all();
        $shift = EmployeeShift::where('dt', $request->on_date)->where('employee_id', $request->employee_id)->first();
        if (!$shift) {
            return response()->json(['errors' => ['on_date' => ['No shift found for this date.']]], 422);
        }
        $input["employee_shift_id"] = $shift->id;
        $tu = TimeUpdate::create($input);
        AttendanceMachineController::reEvaluateShift($request->employee_id, $request->on_date);
        return $tu;
    }

    public function update(Request $request){
        $request->validate([
            'on_date' => 'required|date',
            'in_time' => 'required',
            'out_time' => 'required',
        ]);

        $input = $request->all();
        $shift = EmployeeShift::where('dt', $request->on_date)->where('employee_id', $request->employee_id)->first();
        if ($shift) {
            $input["employee_shift_id"] = $shift->id;
        }
        $tu = TimeUpdate::find($request->id);
        if ($tu) {
            $oldDate = $tu->on_date;
            $oldEmp = $tu->employee_id;
            $tu->update($input);
            AttendanceMachineController::reEvaluateShift($oldEmp, $oldDate);
            if ($oldDate !== $request->on_date || $oldEmp !== $request->employee_id) {
                AttendanceMachineController::reEvaluateShift($request->employee_id, $request->on_date);
            }
        }
        return response()->json(['message' => 'Time update updated successfully']);
    }

    public function delete(Request $request){
        $tu = TimeUpdate::find($request->id);
        if ($tu) {
            $employee_id = $tu->employee_id;
            $on_date = $tu->on_date;
            $tu->delete();
            AttendanceMachineController::reEvaluateShift($employee_id, $on_date);
        }
        return response()->json(['message' => 'Time update deleted successfully']);
    }

    public function employee($id){

        $response = [
            "employee" => null,
        ];
        
        $response["employee"] = Employee::where(function($q) use ($id) {
                $q->where('employee_code', $id)
                  ->orWhere('phone', 'LIKE', "%$id%")
                  ->orWhere('email', 'LIKE', "%$id%")
                  ->orWhere('first_name', 'LIKE', "%$id%")
                  ->orWhere('last_name', 'LIKE', "%$id%");
            })->first();

        return $response;
    }
}
