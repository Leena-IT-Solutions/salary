<template>
    <div class="leave-approval-dashboard">
        <!-- Top bar search -->
        <div class="search-bar-modern p-4 mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-5">
                    <label class="form-label fw-bold text-muted small text-uppercase">Employee Search</label>
                    <div class="input-group input-group-lg shadow-sm position-relative">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-person-search text-primary"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" 
                               @keyup.enter="getEmployee()" 
                               @input="onSearchInput()"
                               placeholder="SEARCH BY NAME, CODE, EMAIL OR MOBILE..." 
                               v-model="employee_code"
                               autocomplete="off">
                        
                        <!-- Suggestions Dropdown -->
                        <div v-if="showSuggestions && suggestions.length > 0" class="suggestions-dropdown shadow-lg rounded-3">
                            <ul class="list-unstyled mb-0">
                                <li v-for="emp in suggestions" :key="emp.id" 
                                    @click="selectEmployee(emp)"
                                    class="suggestion-item p-3 d-flex align-items-center cursor-pointer border-bottom">
                                    <div class="avatar-suggestion me-3 bg-soft-primary text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold">
                                        {{ (emp.first_name ? emp.first_name[0] : '') }}{{ (emp.last_name ? emp.last_name[0] : '') }}
                                    </div>
                                    <div>
                                        <div class="fw-bold mb-0 text-dark">{{ emp.first_name }} {{ emp.last_name }}</div>
                                        <div class="small text-muted">ID: {{ emp.employee_code }} • {{ emp.phone || 'No Phone' }}</div>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold text-muted small text-uppercase">Financial Year</label>
                    <div class="input-group input-group-lg shadow-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-calendar3 text-primary"></i></span>
                        <select class="form-select border-start-0 ps-0" v-model="selected_fy" @change="getEmployee()">
                            <option v-for="f in fys" :key="f.val" :value="f.val">{{ f.key }}</option>
                        </select>
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <button class="btn btn-primary btn-lg w-100 shadow-sm fw-bold" @click="getEmployee()">
                        <i class="bi bi-arrow-repeat me-2"></i> REFRESH DATA
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Sidebar: Employee Profile & Balances -->
            <div class="col-12 col-xl-4">
                <div v-if="employee" class="profile-card-modern shadow-sm sticky-top" style="top: 20px;">
                    <div class="profile-header text-center p-4">
                        <div class="avatar-placeholder mb-3 mx-auto">
                            {{ employee.first_name ? employee.first_name[0] : '' }}{{ employee.last_name ? employee.last_name[0] : '' }}
                        </div>
                        <h4 class="fw-bold mb-1">{{ employee.first_name }} {{ employee.last_name }}</h4>
                        <span class="badge bg-soft-primary text-primary px-3 rounded-pill">{{ employee.designation || 'EMPLOYEE' }}</span>
                    </div>

                    <div class="leave-summary p-4 pt-0">
                        <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded-3">
                            <div>
                                <div class="text-muted small fw-bold text-uppercase">Total Leave Balance</div>
                                <div class="h3 fw-bold mb-0">{{ totalUsed() }} <small class="text-muted">/ {{ (employee.employee_leave_group && employee.employee_leave_group.leave_group) ? employee.employee_leave_group.leave_group.total_leaves : 0 }}</small></div>
                            </div>
                            <div class="leave-progress-circle">
                                <!-- Could use a circular progress here -->
                                <i class="bi bi-pie-chart-fill text-primary" style="font-size: 2rem;"></i>
                            </div>
                        </div>

                        <div class="leave-type-list">
                            <h6 class="fw-bold mb-3 text-uppercase small text-muted">Leave Type Breakdown</h6>
                            <template v-if="employee.employee_leave_group && employee.employee_leave_group.leave_group">
                                <div v-for="lll in employee.employee_leave_group.leave_group.lgh" :key="lll.id" class="mb-3">
                                    <div class="d-flex justify-content-between mb-1 small">
                                        <span class="fw-medium">{{ lll.leave_master ? lll.leave_master.leave_type : 'Unknown' }}</span>
                                        <span class="fw-bold">{{ getUsed(lll.leave_master_id) }} / {{ lll.no_of_leaves }}</span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar" role="progressbar" 
                                             :style="{ width: (getUsed(lll.leave_master_id) / lll.no_of_leaves * 100) + '%' }" 
                                             :class="getProgressBarClass(getUsed(lll.leave_master_id) / lll.no_of_leaves)"></div>
                                    </div>
                                </div>
                            </template>
                            <div v-else class="text-muted small p-3 bg-light rounded text-center">
                                No leave group assigned for this period.
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="empty-state-card text-center p-5 shadow-sm bg-white rounded-4 border-dashed">
                    <i class="bi bi-person-badge text-muted display-4"></i>
                    <p class="mt-3 text-muted">Enter employee code to view leave summary and profile.</p>
                </div>
            </div>

            <!-- Right Content: Form and History -->
            <div class="col-12 col-xl-8">
                <!-- Data Entry Form -->
                <div v-if="(item && employee) || item.id != null" class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">
                            {{ item.id ? 'Modify Leave Application' : 'Create New Leave Entry' }}
                        </h5>
                        <button v-if="item.id" class="btn btn-sm btn-outline-secondary rounded-pill px-3" @click="reset()">
                            Cancel Edit
                        </button>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <forms-select-field name="leave_master_id" label="Leave Type" v-model="item.leave_master_id" :error="errors.leave_master_id" classes="col-12 col-lg-6" 
                            :options="leaves"></forms-select-field>

                            <template v-if="item.id == null">
                                <forms-date-field name="from" label="From Date" v-model="item.from" :error="errors.from" classes="col-12 col-lg-3"></forms-date-field>
                                <forms-date-field name="to" label="To Date" v-model="item.to" :error="errors.to" classes="col-12 col-lg-3"></forms-date-field>
                            </template>
                            <template v-else>
                                <forms-date-field name="on_date" label="On Date" v-model="item.on_date" :error="errors.on_date" classes="col-12 col-lg-6"></forms-date-field>
                            </template>

                            <forms-select-field name="status" label="Application Status" v-model="item.status" :error="errors.status" classes="col-12 col-lg-4" 
                            :options="[{ key: 'Approved', val: 'Approved' }, { key: 'Rejected', val: 'Rejected' }, { key: 'Pending', val: 'Pending' }]"></forms-select-field>

                            <forms-select-field name="is_halfday" label="Half-Day Leave?" v-model="item.is_halfday" :error="errors.is_halfday" classes="col-12 col-lg-4" 
                            :options="[{ key: 'Yes', val: 'Yes' }, { key: 'No', val: 'No' }]"></forms-select-field>

                            <forms-select-field name="is_lop" label="Loss of Pay (LOP)?" v-model="item.is_lop" :error="errors.is_lop" classes="col-12 col-lg-4" 
                            :options="[{ key: 'Yes', val: 'Yes' }, { key: 'No', val: 'No' }]"></forms-select-field>

                            <forms-text-field name="reason" label="Reason for Leave" v-model="item.reason" :error="errors.reason" classes="col-12"></forms-text-field>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                            <div v-if="item.id">
                                <button v-if="!isDelete" class="btn btn-outline-danger btn-lg px-4" @click="deleteItem()">
                                    <i class="bi bi-trash me-2"></i> Delete
                                </button>
                                <button v-else class="btn btn-danger btn-lg px-4 animate__animated animate__shakeX" @click="deleteNow()">
                                    Confirm Deletion
                                </button>
                            </div>
                            <div v-else></div>
                            
                            <forms-submit-button name="" v-model="loading" :label="item.id ? 'Update Leave' : 'Submit Leave'" @click="save()" classes="btn-lg px-5"></forms-submit-button>
                        </div>
                    </div>
                </div>

                <!-- History Table -->
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white border-0 py-3">
                        <div class="row align-items-center">
                            <div class="col text-start">
                                <h5 class="fw-bold mb-0">Approval History</h5>
                            </div>
                            <div class="col-auto">
                                <div class="input-group input-group-sm">
                                    <input type="text" v-model="params.value" class="form-control" placeholder="Search history..." @keyup.enter="search()">
                                    <button class="btn btn-primary" @click="search()"><i class="bi bi-search"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr class="text-uppercase small fw-bold text-muted">
                                    <th class="ps-4 border-0">Details</th>
                                    <th class="border-0">Type</th>
                                    <th class="border-0">Date</th>
                                    <th class="border-0">Status</th>
                                    <th class="pe-4 border-0 text-end">Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="row in items" :key="row.id" class="cursor-pointer" @click="edit(row)">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm me-3 bg-soft-info text-info rounded-circle d-flex align-items-center justify-content-center">
                                                {{ row.employee?.first_name ? row.employee.first_name[0] : '?' }}{{ row.employee?.last_name ? row.employee.last_name[0] : '' }}
                                            </div>
                                            <div>
                                                <div class="fw-bold">{{ row.employee ? `${row.employee.first_name || ''} ${row.employee.last_name || ''}`.trim() : 'Deleted Employee' }}</div>
                                                <div class="text-muted small">#{{ row.employee?.employee_code || 'N/A' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-secondary text-secondary border border-secondary border-opacity-25 px-2">
                                            {{ row.leave_master?.leave_type || 'Leave' }}
                                        </span>
                                    </td>
                                    <td class="fw-medium">{{ formatDate(row.on_date) }}</td>
                                    <td>
                                        <span :class="getStatusBadgeClass(row.status)">
                                            {{ row.status }}
                                        </span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <button class="btn btn-light btn-icon rounded-circle" @click.stop="edit(row)">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="items.length === 0">
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox display-4 d-block mb-3"></i>
                                        No approval history found matching your criteria.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white border-0 text-center py-3">
                        <button class="btn btn-outline-dark rounded-pill px-4 btn-sm" :disabled="next_page_url == null" @click="fetch()">
                            <i class="bi bi-chevron-down me-2"></i> Load More Applications
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from "axios";
export default {

    props: ['leaves', 'fy', 'fys'],

    data(){
        return {
            loading: false,
            isDelete: false,
            item: {
                id: null,
                employee_id: null,
                leave_master_id: null,
                employee_shift_id: null,
                on_date: null,
                from: null,
                to: null,
                reason: null,
                status: null,
                is_halfday: null,
                is_lop: null,
            },
            items: [],
            next_page_url: null,
            current_page: 1,
            params: {
                key: null,
                value: null,
                by: 'id',
                order: 'desc',
                rows: 1,
            },
            employee_code: null,
            employee: null,
            selected_fy: this.fy ? this.fy.id : null,
            used: null,
            errors: {},
            searchTimer: null,
            suggestions: [],
            showSuggestions: false,
            suggestionTimer: null,
        };
    },

    watch: {
        "params.value": function (val) {
            if (this.searchTimer) clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => {
                this.search();
            }, 500);
        },
    },

    methods: {

        reset(){
            this.item.id = null;
            this.item.employee_id = null;
            this.item.leave_master_id = null;
            this.item.from = null;
            this.item.to = null;
            this.item.on_date = null;
            this.item.reason = null;
            this.item.status = null;
            this.item.is_halfday = null;
            this.item.is_lop = null;
            this.employee = null;
            this.used = null;
            this.isDelete = false;
            this.errors = {};
        },

        edit(entry){
            this.errors = {};
            this.item.id = entry.id;
            this.item.employee_id = entry.employee_id;
            this.item.leave_master_id = entry.leave_master_id;
            this.item.on_date = entry.on_date;
            this.item.reason = entry.reason;
            this.item.status = entry.status;
            this.item.is_halfday = entry.is_halfday;
            this.item.is_lop = entry.is_lop;
            
            // Fetch employee data if editing from history
            if(entry.employee && entry.employee.employee_code){
                this.employee_code = entry.employee.employee_code;
                this.getEmployee();
            }
        },

        search(){
            this.current_page = 1;
            this.next_page_url = null;
            this.items = [];
            this.fetch();
        },

        orderBy(col){
            this.params.by = col;
            this.params.order = this.params.order == 'asc' ? 'desc' : 'asc';
            this.search();
        },

        save(){
            this.errors = {};
            if(this.item.id == null){
                this.add();
            } else {
                this.update();
            }
        },

        fetch(){
            let url = '/approvals/leave/fetch';
            if(this.next_page_url != null){
                url = this.next_page_url;
            }
            axios.get(url, {params: this.params}).then(res => {
                this.next_page_url = res.data.next_page_url;
                this.current_page = res.data.current_page;

                if(this.current_page == 1){
                    this.items = res.data.data;
                } else {
                    res.data.data.forEach(res => {
                        this.items.push(res);
                    });
                }
                this.loading = false;
            });
        },

        add(){
            this.loading = true;
            axios.post('/approvals/leave/add', this.item).then(res => {
                this.reset();
                this.search();
                this.employee_code = null;
            }).catch(err => {
                if(err.response && err.response.status == 422){
                    this.errors = err.response.data.errors;
                }
            }).finally(() => {
                this.loading = false;
            });
        },

        update(){
            this.loading = true;
            axios.post('/approvals/leave/update', this.item).then(res => {
                this.reset();
                this.search();
                this.employee_code = null;
            }).catch(err => {
                if(err.response && err.response.status == 422){
                    this.errors = err.response.data.errors;
                }
            }).finally(() => {
                this.loading = false;
            });
        },

        deleteItem(){
            this.isDelete = true;
        },

        deleteNow(){
            this.loading = true;
            axios.post('/approvals/leave/delete', this.item).then(res => {
                this.reset();
                this.search();
            }).finally(() => {
                this.loading = false;
            });
        },

        getEmployee(){
            this.showSuggestions = false;
            if(this.employee_code && this.selected_fy){
                axios.get('/approvals/leave/employee/' + this.employee_code + '/fy/' + this.selected_fy).then(res => {
                    this.employee = res.data.employee;
                    this.used = res.data.leaves_availed;
                    if(this.employee){
                        this.item.employee_id = this.employee.id;
                    }
                });
            }
        },

        onSearchInput(){
            if (this.suggestionTimer) clearTimeout(this.suggestionTimer);
            if (!this.employee_code || this.employee_code.length < 2) {
                this.suggestions = [];
                this.showSuggestions = false;
                return;
            }
            this.suggestionTimer = setTimeout(() => {
                this.fetchSuggestions();
            }, 300);
        },

        fetchSuggestions(){
            axios.get('/employee/api/search', { params: { q: this.employee_code } }).then(res => {
                this.suggestions = res.data;
                this.showSuggestions = true;
            });
        },

        selectEmployee(emp){
            this.employee_code = emp.employee_code;
            this.getEmployee();
            this.suggestions = [];
            this.showSuggestions = false;
        },

        getUsed(id){
            if(!this.used) return 0;
            const lt = this.used.find(item => item.id == id);
            return lt ? parseFloat(lt.used) : 0;
        },

        totalUsed(){
            if(!this.used) return 0;
            return this.used.reduce((sum, item) => sum + parseFloat(item.used), 0);
        },

        formatDate(date) {
            if (!date) return '';
            const options = { year: 'numeric', month: 'short', day: 'numeric' };
            return new Date(date).toLocaleDateString('en-IN', options);
        },

        getStatusBadgeClass(status) {
            const base = "badge px-3 py-2 rounded-pill ";
            if (status === 'Approved') return base + "bg-soft-success text-success";
            if (status === 'Rejected') return base + "bg-soft-danger text-danger";
            return base + "bg-soft-warning text-warning";
        },

        getProgressBarClass(ratio) {
            if (ratio > 0.8) return 'bg-danger';
            if (ratio > 0.5) return 'bg-warning';
            return 'bg-primary';
        }

    },

    created(){
        this.fetch();
        if(this.fy){
            this.selected_fy = this.fy.id;
        }
    },

}
</script>

<style scoped>
.leave-approval-dashboard {
    background-color: #f8fafc;
    min-height: 100vh;
    padding-bottom: 3rem;
}

.search-bar-modern {
    background: white;
    border-radius: 1.5rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
}

.suggestions-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    z-index: 9999;
    margin-top: 0.5rem;
    max-height: 400px;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
}

.suggestion-item {
    transition: all 0.2s;
}

.suggestion-item:hover {
    background-color: #f8fafc;
}

.suggestion-item:last-child {
    border-bottom: none !important;
}

.avatar-suggestion {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
}

.profile-card-modern {
    background: white;
    border-radius: 1.5rem;
    overflow: hidden;
}

.avatar-placeholder {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);
    color: white;
    font-size: 2rem;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 2rem;
    box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.3);
}

.bg-soft-primary { background-color: #eef2ff; }
.text-primary { color: #6366f1 !important; }
.bg-soft-success { background-color: #ecfdf5; }
.text-success { color: #059669 !important; }
.bg-soft-danger { background-color: #fef2f2; }
.text-danger { color: #dc2626 !important; }
.bg-soft-warning { background-color: #fffbeb; }
.text-warning { color: #d97706 !important; }
.bg-soft-info { background-color: #f0f9ff; }
.text-info { color: #0ea5e9 !important; }
.bg-soft-secondary { background-color: #f1f5f9; }
.text-secondary { color: #64748b !important; }

.avatar-sm {
    width: 40px;
    height: 40px;
    font-weight: bold;
}

.btn-icon {
    width: 32px;
    height: 32px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.border-dashed {
    border: 2px dashed #e2e8f0;
}

.card {
    transition: transform 0.2s;
}

.table hover tbody tr:hover {
    background-color: #f8fafc;
}

.progress {
    background-color: #f1f5f9;
}

.cursor-pointer {
    cursor: pointer;
}

.form-label {
    margin-bottom: 0.5rem;
}

.input-group-text {
    border-right: none;
}

.form-control:focus, .form-select:focus {
    box-shadow: none;
    border-color: #6366f1;
}

/* Animations */
@keyframes shakeX {
    from, to { transform: translate3d(0, 0, 0); }
    10%, 30%, 50%, 70%, 90% { transform: translate3d(-10px, 0, 0); }
    20%, 40%, 60%, 80% { transform: translate3d(10px, 0, 0); }
}
.animate__shakeX { animation-name: shakeX; animation-duration: 0.5s; }
</style>