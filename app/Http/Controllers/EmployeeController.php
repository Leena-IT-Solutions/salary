<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\EmployeeTenure;
use App\Models\WorkLocation;
use App\Models\Designation;
use App\Models\Department;
use App\Models\LeaveGroup;
use App\Models\SalaryGroup;
use App\Models\ServicesComponent;

use App\Exports\EmployeeExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class EmployeeController extends Controller
{
    public function employee_manager(){
        $departments = Department::orderBy('department', 'asc')->get(['id', 'department']);
        $designations = Designation::orderBy('designation', 'asc')->get(['id', 'designation']);
        return view('employee.employee_manager', compact('departments', 'designations'));
    }

    public function profile($id){
        $employee = Employee::with([
            'employee_work_location.work_location',
            'employee_salary.salary_group.earnings',
            'employee_salary.es_statutories.statutory_compliance.statutory_compliance_conditions',
            'employee_tenures',
        ])->find($id);

        $salary_breakup = [
            'earnings' => [],
            'deductions' => [],
            'net_pay' => 0,
            'gross_pay' => 0,
            'ctc' => 0,
            'employer_contribution' => 0
        ];

        if ($employee && $employee->employee_salary) {
            $salary = $employee->employee_salary;
            $salary_breakup['ctc'] = $salary->ctc;
            $salary_breakup['gross_pay'] = $salary->gross_pay;
            $salary_breakup['net_pay'] = $salary->net_pay;
            $salary_breakup['employer_contribution'] = $salary->employer_contribution;

            // 1. Calculate Earnings
            if ($salary->salary_group) {
                foreach ($salary->salary_group->earnings as $earning) {
                    if (!$earning->is_active) continue;

                    $amount = 0;
                    if ($earning->is_basic_pay) {
                        $amount = $salary->basic_pay;
                    } elseif ($earning->calculation === 'CTC') {
                        $amount = ($salary->ctc * $earning->value) / 100;
                    } elseif ($earning->calculation === 'Basic') {
                        $amount = ($salary->basic_pay * $earning->value) / 100;
                    } elseif ($earning->calculation === 'Flat') {
                        $amount = $earning->value;
                    } elseif ($earning->calculation === 'Remaining') {
                        $amount = $salary->remaining_amount;
                    }

                    $salary_breakup['earnings'][] = [
                        'name' => $earning->name,
                        'calculation' => $earning->calculation,
                        'value' => $earning->value,
                        'amount' => round($amount, 2)
                    ];
                }
            }

            // 2. Calculate Deductions (Selected Statutories)
            foreach ($salary->es_statutories as $statutory) {
                $comp = $statutory->statutory_compliance;
                $active_cond = null;
                if ($comp) {
                    foreach ($comp->statutory_compliance_conditions as $cond) {
                        if ($cond->is_active && 
                            ($cond->gender === 'All' || $cond->gender === $employee->gender) &&
                            ($cond->employee_contribution != null && $cond->employee_contribution != 0)) {
                            
                            $salary_amount = 0;
                            if ($cond->salary_type === 'Basic Pay') {
                                $salary_amount = $salary->basic_pay;
                            } elseif ($cond->salary_type === 'CTC') {
                                $salary_amount = $salary->ctc;
                            } elseif ($cond->salary_type === 'Gross Pay') {
                                $salary_amount = $salary->gross_pay;
                            }

                            if ($salary_amount >= ($cond->min_salary ?: 0) && (($cond->max_salary ?: 0) == 0 || $salary_amount <= $cond->max_salary)) {
                                $active_cond = $cond;
                                break;
                            }
                        }
                    }
                }

                if ($active_cond) {
                    $salary_amount = 0;
                    if ($active_cond->salary_type === 'Basic Pay') {
                        $salary_amount = $salary->basic_pay;
                    } elseif ($active_cond->salary_type === 'CTC') {
                        $salary_amount = $salary->ctc;
                    } elseif ($active_cond->salary_type === 'Gross Pay') {
                        $salary_amount = $salary->gross_pay;
                    }

                    if ($active_cond->restrict_salary_for_calculation != null && 
                        $active_cond->restrict_salary_for_calculation != 0 &&
                        $salary_amount > $active_cond->restrict_salary_for_calculation) {
                        $salary_amount = $active_cond->restrict_salary_for_calculation;
                    }

                    $employee_contrib = 0;
                    if ($active_cond->calculation === 'Flat') {
                        $employee_contrib = $active_cond->employee_contribution ?: 0;
                    } elseif ($active_cond->calculation === 'Percentage') {
                        $employee_contrib = ($salary_amount * $active_cond->employee_contribution) / 100;
                    }

                    if ($active_cond->max_employee_contribution != null && $active_cond->max_employee_contribution != 0 && $employee_contrib > $active_cond->max_employee_contribution) {
                        $employee_contrib = $active_cond->max_employee_contribution;
                    }

                    $salary_breakup['deductions'][] = [
                        'name' => $comp->scheme_name,
                        'type' => $comp->abbreviation,
                        'amount' => round($employee_contrib, 2)
                    ];
                }
            }
        }

        $work_locations = WorkLocation::get(['id as val', 'location_name as key']);
        $designations = Designation::get(['id as val', 'designation as key']);
        $departments = Department::get(['id as val', 'department as key']);
        $leave_groups = LeaveGroup::get(['id as val', 'name as key']);
        $salary_groups = SalaryGroup::where('is_active', true)->get(['id as val', 'salary_group_name as key']);
        $services = ServicesComponent::get(['id as val', 'name as key']);
        return view('employee.profile', compact('employee', 'salary_breakup', 'work_locations', 'designations', 'departments', 'leave_groups', 'salary_groups', 'services'));
    }

    protected function getFilteredEmployeesQuery(Request $request){
        $by = $request->get('by', 'id');
        $order = $request->get('order', 'desc');
        $key = $request->get('key');
        $value = $request->get('value');

        $employees = Employee::orderBy($by, $order);

        // Search text filter
        if($value != null){
            if($key != null && $key != 'all'){
                $employees = $employees->where($key, 'LIKE', '%'.$value.'%');
            } else {
                $employees = $employees->where(function($query) use ($value) {
                    $query->where('first_name', 'LIKE', '%'.$value.'%')
                          ->orWhere('last_name', 'LIKE', '%'.$value.'%')
                          ->orWhere('employee_code', 'LIKE', '%'.$value.'%')
                          ->orWhere('phone', 'LIKE', '%'.$value.'%')
                          ->orWhere('email', 'LIKE', '%'.$value.'%')
                          ->orWhere('id', 'LIKE', '%'.$value.'%');
                });
            }
        }

        // Status filter (Current/Exited)
        if ($request->filled('status')) {
            if ($request->get('status') === 'current') {
                $employees->whereNull('doe');
            } elseif ($request->get('status') === 'exited') {
                $employees->whereNotNull('doe');
            }
        }

        // Department filter
        if ($request->filled('department_id')) {
            $employees->whereHas('employee_department', function ($q) use ($request) {
                $q->where('department_id', $request->get('department_id'))->whereNull('to');
            });
        }

        // Designation filter
        if ($request->filled('designation_id')) {
            $employees->whereHas('employee_designation', function ($q) use ($request) {
                $q->where('designation_id', $request->get('designation_id'))->whereNull('to');
            });
        }

        // Selected employee IDs filter
        if ($request->filled('employee_ids')) {
            $eids = is_array($request->employee_ids) ? $request->employee_ids : explode(',', $request->employee_ids);
            $eids = array_filter($eids);
            if (!empty($eids)) {
                $employees->whereIn('id', $eids);
            }
        }

        return $employees;
    }

    public function fetch(Request $request){
        $employees = $this->getFilteredEmployeesQuery($request);
        return $employees->with('employee_department.department')
                         ->with('employee_designation.designation')
                         ->with('employee_work_location.work_location')
                         ->with('employee_salary')
                         ->with('employee_photo')
                         ->with('employee_tenures')
                         ->withCount('employee_tenures')
                         ->simplePaginate(25);
    }

    public function add(Request $request){
        $data = $request->all();
        if (!isset($data['nationality']) || $data['nationality'] === null || $data['nationality'] === '') {
            $data['nationality'] = 'Indian';
        }
        if (!isset($data['religion']) || $data['religion'] === null || $data['religion'] === '') {
            $data['religion'] = 'Other';
        }

        $validated = validator($data, [
            'first_name' => 'required|string|max:65',
            'middle_name' => 'nullable|string|max:65',
            'last_name' => 'required|string|max:65',
            'employee_code' => 'required|string|max:65|unique:employees,employee_code',
            'tagid' => 'nullable|string|max:65',
            'email' => 'required|email|max:100',
            'phone' => 'required|string|max:12',
            'doj' => 'nullable|date',
            'doe' => 'nullable|date',
            'dob' => 'required|date',
            'gender' => 'required|in:Male,Female,Other',
            'blood_group' => 'required|in:O +ve,O -ve,A +ve,A -ve,B +ve,B -ve,AB +ve,AB -ve,HH,Other',
            'religion' => 'required|in:Hindu,Muslim,Christian,Sikh,Buddhist,Jain,Atheist,Other',
            'cast' => 'nullable|string|max:100',
            'subcast' => 'nullable|string|max:100',
            'mothertongue' => 'required|string|max:100',
            'nationality' => 'required|string|max:100',
            'marital_status' => 'required|in:Married,Widowed,Separated,Divorced,Single,Other',
            'qualification' => 'nullable|in:No School,Primary,Secondary,Higher secondary,Primary School,Secondary School,High School,Undergraduate,Graduate,Diploma,Masters,Doctorate,Other',
            'degree' => 'nullable|string|max:100',
            'aadhar' => 'nullable|string|max:16',
            'pan' => 'nullable|string|max:16',
            'pf' => 'nullable|string|max:100',
            'old_pf' => 'nullable|string|max:100',
            'uan' => 'nullable|string|max:100',
            'old_uan' => 'nullable|string|max:100',
            'esic' => 'nullable|string|max:100',
            'old_esic' => 'nullable|string|max:100',
        ])->validate();

        $employee = Employee::create($validated);

        EmployeeTenure::create([
            'employee_id' => $employee->id,
            'doj' => $employee->doj,
            'doe' => $employee->doe,
            'pf' => $employee->pf,
            'uan' => $employee->uan,
            'esic' => $employee->esic,
            'rejoin_note' => 'Initial joining',
        ]);

        return $employee;
    }

    public function update(Request $request){
        $data = $request->all();
        if (!isset($data['nationality']) || $data['nationality'] === null || $data['nationality'] === '') {
            $data['nationality'] = 'Indian';
        }
        if (!isset($data['religion']) || $data['religion'] === null || $data['religion'] === '') {
            $data['religion'] = 'Other';
        }

        $validated = validator($data, [
            'id' => 'required|exists:employees,id',
            'first_name' => 'required|string|max:65',
            'middle_name' => 'nullable|string|max:65',
            'last_name' => 'required|string|max:65',
            'employee_code' => 'required|string|max:65|unique:employees,employee_code,' . $request->id,
            'tagid' => 'nullable|string|max:65',
            'email' => 'required|email|max:100',
            'phone' => 'required|string|max:12',
            'doj' => 'nullable|date',
            'doe' => 'nullable|date',
            'dob' => 'required|date',
            'gender' => 'required|in:Male,Female,Other',
            'blood_group' => 'required|in:O +ve,O -ve,A +ve,A -ve,B +ve,B -ve,AB +ve,AB -ve,HH,Other',
            'religion' => 'required|in:Hindu,Muslim,Christian,Sikh,Buddhist,Jain,Atheist,Other',
            'cast' => 'nullable|string|max:100',
            'subcast' => 'nullable|string|max:100',
            'mothertongue' => 'required|string|max:100',
            'nationality' => 'required|string|max:100',
            'marital_status' => 'required|in:Married,Widowed,Separated,Divorced,Single,Other',
            'qualification' => 'nullable|in:No School,Primary,Secondary,Higher secondary,Primary School,Secondary School,High School,Undergraduate,Graduate,Diploma,Masters,Doctorate,Other',
            'degree' => 'nullable|string|max:100',
            'aadhar' => 'nullable|string|max:16',
            'pan' => 'nullable|string|max:16',
            'pf' => 'nullable|string|max:100',
            'old_pf' => 'nullable|string|max:100',
            'uan' => 'nullable|string|max:100',
            'old_uan' => 'nullable|string|max:100',
            'esic' => 'nullable|string|max:100',
            'old_esic' => 'nullable|string|max:100',
        ])->validate();

        $employee = Employee::find($request->id);
        $employee->update($validated);

        // Sync the latest tenure record with current joining/exit dates & statutory IDs
        $latestTenure = EmployeeTenure::where('employee_id', $employee->id)
            ->orderBy('id', 'desc')
            ->first();

        if ($latestTenure) {
            $latestTenure->update([
                'doj' => $employee->doj,
                'doe' => $employee->doe,
                'pf' => $employee->pf,
                'uan' => $employee->uan,
                'esic' => $employee->esic,
            ]);
        } else {
            EmployeeTenure::create([
                'employee_id' => $employee->id,
                'doj' => $employee->doj,
                'doe' => $employee->doe,
                'pf' => $employee->pf,
                'uan' => $employee->uan,
                'esic' => $employee->esic,
                'rejoin_note' => 'Initial employment record',
            ]);
        }

        return $employee;
    }

    public function rejoin(Request $request){
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'rejoin_date' => 'required|date',
            'new_pf' => 'nullable|string|max:100',
            'new_esic' => 'nullable|string|max:100',
            'exit_reason' => 'nullable|string|max:255',
            'rejoin_note' => 'nullable|string|max:255',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);

        if (!$employee->doe) {
            return response()->json([
                'errors' => ['rejoin_date' => ['This employee is already active in service.']]
            ], 422);
        }

        if ($validated['rejoin_date'] <= $employee->doe) {
            return response()->json([
                'errors' => ['rejoin_date' => ["Rejoining date must be after the previous exit date ({$employee->doe})."]]
            ], 422);
        }

        // 1. Ensure the previous tenure is archived cleanly with its exit date and statutory IDs
        $previousTenure = EmployeeTenure::where('employee_id', $employee->id)
            ->orderBy('id', 'desc')
            ->first();

        if ($previousTenure) {
            $previousTenure->update([
                'doj' => $previousTenure->doj ?: $employee->doj,
                'doe' => $employee->doe,
                'pf' => $employee->pf,
                'uan' => $employee->uan,
                'esic' => $employee->esic,
                'exit_reason' => !empty($validated['exit_reason']) ? $validated['exit_reason'] : $previousTenure->exit_reason,
            ]);
        } else {
            EmployeeTenure::create([
                'employee_id' => $employee->id,
                'doj' => $employee->doj,
                'doe' => $employee->doe,
                'pf' => $employee->pf,
                'uan' => $employee->uan,
                'esic' => $employee->esic,
                'exit_reason' => $validated['exit_reason'] ?? null,
                'rejoin_note' => 'Previous employment tenure',
            ]);
        }

        // 2. Roll over PF / ESIC into old_pf / old_esic if a new Member ID is issued
        if (!empty($validated['new_pf']) && trim($validated['new_pf']) !== (string) $employee->pf) {
            if (!empty($employee->pf)) {
                $employee->old_pf = $employee->pf;
            }
            $employee->pf = trim($validated['new_pf']);
        }

        if (!empty($validated['new_esic']) && trim($validated['new_esic']) !== (string) $employee->esic) {
            if (!empty($employee->esic)) {
                $employee->old_esic = $employee->esic;
            }
            $employee->esic = trim($validated['new_esic']);
        }

        // 3. Reactivate the employee on the same employee_code with the new joining date
        $employee->doj = $validated['rejoin_date'];
        $employee->doe = null;
        $employee->save();

        // 4. Create the new active tenure record
        EmployeeTenure::create([
            'employee_id' => $employee->id,
            'doj' => $validated['rejoin_date'],
            'doe' => null,
            'pf' => $employee->pf,
            'uan' => $employee->uan,
            'esic' => $employee->esic,
            'rejoin_note' => !empty($validated['rejoin_note']) ? $validated['rejoin_note'] : 'Rejoined service',
        ]);

        return $employee->fresh(['employee_tenures', 'employee_department.department', 'employee_designation.designation']);
    }

    public function delete(Request $request){
        EmployeeTenure::where('employee_id', $request->id)->delete();
        return Employee::find($request->id)->delete();
    }

    public function search(Request $request){
        $q = $request->get('q');
        if(!$q) return [];
        
        return Employee::where('employee_code', 'LIKE', "%$q%")
            ->orWhere('phone', 'LIKE', "%$q%")
            ->orWhere('email', 'LIKE', "%$q%")
            ->orWhere('first_name', 'LIKE', "%$q%")
            ->orWhere('last_name', 'LIKE', "%$q%")
            ->take(10)
            ->get(['id', 'employee_code', 'first_name', 'last_name', 'phone', 'email']);
    }

    protected function getLocalPhotoPath($employee) {
        if (!$employee || !$employee->employee_photo || !$employee->employee_photo->media) {
            return null;
        }

        $m = $employee->employee_photo->media;

        $possiblePaths = [
            public_path('storage' . $m),
            storage_path('app/public' . $m),
            storage_path('app' . $m),
        ];

        foreach ($possiblePaths as $p) {
            if (file_exists($p) && !is_dir($p)) {
                return $p;
            }
        }

        // Fetch remote image if missing from local filesystem (e.g. production asset)
        $parts = explode('/', $m);
        $encodedParts = array_map('rawurlencode', $parts);
        $encodedMedia = implode('/', $encodedParts);

        $url = str_starts_with($m, 'http') ? $m : url('storage' . $encodedMedia);

        $tmpFile = sys_get_temp_dir() . '/emp_photo_' . $employee->id . '_' . md5($m) . '.jpg';

        if (file_exists($tmpFile) && filesize($tmpFile) > 0) {
            return $tmpFile;
        }

        $ctx = stream_context_create([
            'http' => ['timeout' => 8],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
        ]);

        $content = @file_get_contents($url, false, $ctx);
        if (!$content && !str_starts_with($m, 'http')) {
            $fallbackUrl = 'https://payroll.sarvodayavidyalay.com/storage' . $encodedMedia;
            $content = @file_get_contents($fallbackUrl, false, $ctx);
        }

        if ($content && strlen($content) > 100) {
            file_put_contents($tmpFile, $content);
            return $tmpFile;
        }

        return null;
    }

    public function exportExcel(Request $request){
        $fields = $request->get('fields', ['id', 'first_name', 'last_name', 'employee_code', 'email', 'phone']);
        $headings = $request->get('headings', ['Staff ID', 'First Name', 'Last Name', 'Code', 'Email', 'Phone']);

        $employees = $this->getFilteredEmployeesQuery($request)
            ->with([
                'employee_department.department',
                'employee_designation.designation',
                'employee_work_location.work_location',
                'employee_photo'
            ])
            ->get();

        $data = [];
        $drawingsData = [];
        $rowIndex = 2; // Row 1 is heading row

        foreach ($employees as $employee) {
            $row = [];
            foreach ($fields as $colIndex => $field) {
                switch ($field) {
                    case 'photo':
                        $row[] = ''; // Empty string in text cell, Drawing will overlay image
                        $photoPath = $this->getLocalPhotoPath($employee);
                        if ($photoPath) {
                            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                            $drawingsData[] = [
                                'path' => $photoPath,
                                'coordinate' => $colLetter . $rowIndex
                            ];
                        }
                        break;
                    case 'department':
                        $row[] = optional($employee->employee_department)->department ? $employee->employee_department->department->department : '—';
                        break;
                    case 'designation':
                        $row[] = optional($employee->employee_designation)->designation ? $employee->employee_designation->designation->designation : '—';
                        break;
                    case 'work_location':
                        $row[] = optional($employee->employee_work_location)->work_location ? $employee->employee_work_location->work_location->location_name : '—';
                        break;
                    case 'dob':
                        $row[] = $employee->dob ? date('d/m/Y', strtotime($employee->dob)) : '—';
                        break;
                    case 'doj':
                        $row[] = $employee->doj ? date('d/m/Y', strtotime($employee->doj)) : '—';
                        break;
                    case 'doe':
                        $row[] = $employee->doe ? date('d/m/Y', strtotime($employee->doe)) : '—';
                        break;
                    default:
                        $row[] = $employee->$field ?? '—';
                        break;
                }
            }
            $data[] = $row;
            $rowIndex++;
        }

        return Excel::download(new EmployeeExport($data, $headings, $drawingsData), 'employees_export.xlsx');
    }

    public function exportPdf(Request $request){
        $fields = $request->get('fields', ['id', 'first_name', 'last_name', 'employee_code', 'email', 'phone']);
        $headings = $request->get('headings', ['Staff ID', 'First Name', 'Last Name', 'Code', 'Email', 'Phone']);

        $employees = $this->getFilteredEmployeesQuery($request)
            ->with([
                'employee_department.department',
                'employee_designation.designation',
                'employee_work_location.work_location'
            ])
            ->get();

        $pdf = Pdf::loadView('pdf.employee_list', compact('employees', 'fields', 'headings'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('employees_export.pdf');
    }

    public function exportCsv(Request $request){
        $fields = $request->get('fields', ['id', 'first_name', 'last_name', 'employee_code', 'email', 'phone']);
        $headings = $request->get('headings', ['Staff ID', 'First Name', 'Last Name', 'Code', 'Email', 'Phone']);

        $employees = $this->getFilteredEmployeesQuery($request)
            ->with([
                'employee_department.department',
                'employee_designation.designation',
                'employee_work_location.work_location',
                'employee_photo',
                'employee_address'
            ])
            ->get();

        $filename = "employees_export_" . date('Y-m-d') . ".csv";

        $headers = [
            "Content-Type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"$filename\"",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function() use($employees, $fields, $headings) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, $headings);

            foreach ($employees as $employee) {
                $row = [];
                foreach ($fields as $field) {
                    switch ($field) {
                        case 'department':
                            $row[] = optional($employee->employee_department)->department ? $employee->employee_department->department->department : '—';
                            break;
                        case 'designation':
                            $row[] = optional($employee->employee_designation)->designation ? $employee->employee_designation->designation->designation : '—';
                            break;
                        case 'work_location':
                            $row[] = optional($employee->employee_work_location)->work_location ? $employee->employee_work_location->work_location->location_name : '—';
                            break;
                        case 'dob':
                            $row[] = $employee->dob ? date('d/m/Y', strtotime($employee->dob)) : '—';
                            break;
                        case 'doj':
                            $row[] = $employee->doj ? date('d/m/Y', strtotime($employee->doj)) : '—';
                            break;
                        case 'doe':
                            $row[] = $employee->doe ? date('d/m/Y', strtotime($employee->doe)) : '—';
                            break;
                        default:
                            $row[] = $employee->$field ?? '—';
                            break;
                    }
                }
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportCanvaCsv(Request $request){
        $employees = $this->getFilteredEmployeesQuery($request)
            ->with([
                'employee_department.department',
                'employee_designation.designation',
                'employee_work_location.work_location',
                'employee_photo',
                'employee_address'
            ])
            ->get();

        $filename = "canva_icard_employees_" . date('Y-m-d') . ".csv";

        $headers = [
            "Content-Type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"$filename\"",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        // Headers matching Canva template variable names
        $columns = ['photo', 'myname', 'designation', 'phone', 'employee_code', 'blood_group', 'dob', 'addr'];

        $callback = function() use($employees, $columns) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
            fputcsv($file, $columns);

            foreach ($employees as $emp) {
                $photoUrl = optional($emp->employee_photo)->media ? url('storage' . $emp->employee_photo->media) : '';
                $fullName = strtoupper(trim($emp->first_name . ' ' . ($emp->middle_name ? $emp->middle_name . ' ' : '') . $emp->last_name));
                $designation = strtoupper(optional(optional($emp->employee_designation)->designation)->designation ?? '');
                $phone = $emp->phone ?? '';
                $code = $emp->employee_code ?? '';
                $bg = $emp->blood_group ?? '';
                $dob = $emp->dob ? date('d/m/Y', strtotime($emp->dob)) : '';

                $addrObj = $emp->employee_address;
                $addrParts = [];
                if ($addrObj) {
                    if ($addrObj->address) $addrParts[] = $addrObj->address;
                    if ($addrObj->city) $addrParts[] = $addrObj->city;
                    if ($addrObj->state) $addrParts[] = $addrObj->state;
                    if ($addrObj->pincode) $addrParts[] = $addrObj->pincode;
                }
                $addrStr = implode(', ', $addrParts);

                fputcsv($file, [
                    $photoUrl,
                    $fullName,
                    $designation,
                    $phone,
                    $code,
                    $bg,
                    $dob,
                    $addrStr
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportCanvaExcel(Request $request){
        $employees = $this->getFilteredEmployeesQuery($request)
            ->with([
                'employee_department.department',
                'employee_designation.designation',
                'employee_work_location.work_location',
                'employee_photo',
                'employee_address'
            ])
            ->get();

        $headings = ['photo', 'myname', 'designation', 'phone', 'employee_code', 'blood_group', 'dob', 'addr'];
        $data = [];
        $drawingsData = [];
        $rowIndex = 2; // Row 1 is headings

        foreach ($employees as $emp) {
            $photoPath = $this->getLocalPhotoPath($emp);
            if ($photoPath) {
                $drawingsData[] = [
                    'path' => $photoPath,
                    'coordinate' => 'A' . $rowIndex
                ];
            }

            $fullName = strtoupper(trim($emp->first_name . ' ' . ($emp->middle_name ? $emp->middle_name . ' ' : '') . $emp->last_name));
            $designation = strtoupper(optional(optional($emp->employee_designation)->designation)->designation ?? '');
            $phone = $emp->phone ?? '';
            $code = $emp->employee_code ?? '';
            $bg = $emp->blood_group ?? '';
            $dob = $emp->dob ? date('d/m/Y', strtotime($emp->dob)) : '';

            $addrObj = $emp->employee_address;
            $addrParts = [];
            if ($addrObj) {
                if ($addrObj->address) $addrParts[] = $addrObj->address;
                if ($addrObj->city) $addrParts[] = $addrObj->city;
                if ($addrObj->state) $addrParts[] = $addrObj->state;
                if ($addrObj->pincode) $addrParts[] = $addrObj->pincode;
            }
            $addrStr = implode(', ', $addrParts);

            $data[] = [
                '', // Column A cell text left empty for embedded Drawing photo
                $fullName,
                $designation,
                $phone,
                $code,
                $bg,
                $dob,
                $addrStr
            ];

            $rowIndex++;
        }

        $filename = "canva_icard_employees_" . date('Y-m-d') . ".xlsx";
        return Excel::download(new EmployeeExport($data, $headings, $drawingsData), $filename);
    }
}
