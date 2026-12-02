<template>
    <div class="admin-dashboard animate__animated animate__fadeIn">
        <!-- Top Welcome & Quick Actions Header -->
        <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3 mb-4">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h3 class="fw-bold text-dark m-0">Welcome back, {{ payload.user_name }}!</h3>
                    <span class="badge rounded-pill px-3 py-1.5 fw-bold d-inline-flex align-items-center gap-1" :class="dayStatusClass">
                        <i :class="['bi', dayStatusIcon]"></i>
                        {{ payload.day_status.label }}
                    </span>
                </div>
                <p class="text-secondary small m-0">
                    <i class="bi bi-calendar3 me-1"></i>{{ payload.today_formatted }} • Live organization &amp; operational overview
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="/run_payroll" class="btn btn-primary btn-sm px-3 py-2 rounded-pill fw-semibold shadow-sm d-inline-flex align-items-center gap-2">
                    <i class="bi bi-cash-stack"></i> Run Payroll
                </a>
                <a href="/attendance" class="btn btn-white bg-white border btn-sm px-3 py-2 rounded-pill fw-semibold shadow-sm text-dark d-inline-flex align-items-center gap-2">
                    <i class="bi bi-fingerprint text-primary"></i> Attendance
                </a>
                <a href="/employee_shift" class="btn btn-white bg-white border btn-sm px-3 py-2 rounded-pill fw-semibold shadow-sm text-dark d-inline-flex align-items-center gap-2">
                    <i class="bi bi-clock-history text-info"></i> Shift Manager
                </a>
                <a href="/employee/employee_manager" class="btn btn-white bg-white border btn-sm px-3 py-2 rounded-pill fw-semibold shadow-sm text-dark d-inline-flex align-items-center gap-2">
                    <i class="bi bi-people text-success"></i> Employees
                </a>
            </div>
        </div>

        <!-- Point 2: Smarter Clickable KPI Cards -->
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-3 mb-4">
            <!-- Active Employees -->
            <div class="col">
                <a href="/employee/employee_manager" class="card kpi-card h-100 p-3.5 border-0 shadow-premium text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="kpi-icon bg-primary bg-opacity-10 text-primary rounded-3">
                            <i class="bi bi-people-fill fs-5"></i>
                        </div>
                        <i class="bi bi-arrow-up-right text-muted small kpi-arrow"></i>
                    </div>
                    <div class="text-secondary fw-semibold text-uppercase extra-small letter-spacing-1 mb-1">Active Employees</div>
                    <div class="h2 fw-bold text-dark m-0">{{ payload.stats.total_employees }}</div>
                    <div class="extra-small text-muted mt-1">Active roster</div>
                </a>
            </div>

            <!-- Present Today -->
            <div class="col">
                <a href="/attendance" class="card kpi-card h-100 p-3.5 border-0 shadow-premium border-start border-success border-4 text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="kpi-icon bg-success bg-opacity-10 text-success rounded-3">
                            <i class="bi bi-person-check-fill fs-5"></i>
                        </div>
                        <span v-if="payload.stats.late_today > 0" class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill extra-small fw-bold px-2 py-1">
                            <i class="bi bi-clock me-0.5"></i>{{ payload.stats.late_today }} Late
                        </span>
                        <i v-else class="bi bi-arrow-up-right text-muted small kpi-arrow"></i>
                    </div>
                    <div class="text-secondary fw-semibold text-uppercase extra-small letter-spacing-1 mb-1">Present Today</div>
                    <div class="d-flex align-items-baseline gap-1">
                        <span class="h2 fw-bold text-success m-0">{{ payload.stats.present }}</span>
                        <span class="text-muted small">/ {{ payload.stats.total_employees }}</span>
                    </div>
                    <div class="extra-small text-muted mt-1">{{ attendanceRate }}% check-in rate</div>
                </a>
            </div>

            <!-- On Leave / On Duty -->
            <div class="col">
                <a href="/attendance" class="card kpi-card h-100 p-3.5 border-0 shadow-premium border-start border-info border-4 text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="kpi-icon bg-info bg-opacity-10 text-info rounded-3">
                            <i class="bi bi-briefcase-fill fs-5"></i>
                        </div>
                        <i class="bi bi-arrow-up-right text-muted small kpi-arrow"></i>
                    </div>
                    <div class="text-secondary fw-semibold text-uppercase extra-small letter-spacing-1 mb-1">Leave / On Duty</div>
                    <div class="h2 fw-bold text-info m-0">{{ payload.stats.leave_or_duty }}</div>
                    <div class="extra-small text-muted mt-1">
                        {{ payload.stats.on_leave }} Leave • {{ payload.stats.on_duty }} On Duty
                    </div>
                </a>
            </div>

            <!-- True Absent Today -->
            <div class="col">
                <a href="/attendance" class="card kpi-card h-100 p-3.5 border-0 shadow-premium border-start border-danger border-4 text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="kpi-icon bg-danger bg-opacity-10 text-danger rounded-3">
                            <i class="bi bi-person-x-fill fs-5"></i>
                        </div>
                        <i class="bi bi-arrow-up-right text-muted small kpi-arrow"></i>
                    </div>
                    <div class="text-secondary fw-semibold text-uppercase extra-small letter-spacing-1 mb-1">Absent Today</div>
                    <div class="d-flex align-items-baseline gap-1">
                        <span class="h2 fw-bold m-0" :class="payload.day_status.is_off ? 'text-secondary' : 'text-danger'">{{ payload.stats.absent }}</span>
                        <span v-if="!payload.day_status.is_off" class="text-muted small">/ {{ payload.stats.total_employees }}</span>
                    </div>
                    <div class="extra-small mt-1" :class="payload.day_status.is_off ? 'text-success fw-semibold' : 'text-muted'">
                        {{ payload.day_status.is_off ? 'Non-working day (' + payload.day_status.type + ')' : 'Excludes approved leaves' }}
                    </div>
                </a>
            </div>

            <!-- Pending Approvals -->
            <div class="col">
                <a href="/approvals/pending" class="card kpi-card h-100 p-3.5 border-0 shadow-premium border-start border-warning border-4 text-decoration-none">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="kpi-icon bg-warning bg-opacity-10 text-warning rounded-3">
                            <i class="bi bi-lightning-charge-fill fs-5"></i>
                        </div>
                        <span v-if="livePendingCount > 0" class="badge bg-danger rounded-pill">{{ livePendingCount }}</span>
                        <i v-else class="bi bi-check2-circle text-success"></i>
                    </div>
                    <div class="text-secondary fw-semibold text-uppercase extra-small letter-spacing-1 mb-1">Pending Approvals</div>
                    <div class="h2 fw-bold text-warning m-0">{{ livePendingCount }}</div>
                    <div class="extra-small text-muted mt-1 text-truncate">
                        L:{{ liveBreakdown.leave }} • T:{{ liveBreakdown.time }} • S:{{ liveBreakdown.short }} • OT:{{ liveBreakdown.overtime }}
                    </div>
                </a>
            </div>
        </div>

        <!-- Main Operational Grid -->
        <div class="row g-4">
            <!-- Left Column: 1-Click Pending Approvals + Upcoming Calendar Holidays -->
            <div class="col-12 col-xl-8 d-flex flex-column gap-4">
                <!-- Point 4A: 1-Click Approve / Reject Table -->
                <div class="card no-hover-lift border-0 shadow-premium rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="fw-bold m-0"><i class="bi bi-inbox-fill text-primary me-2"></i>Recent Pending Approvals</h5>
                            <span v-if="livePendingCount > 0" class="badge bg-warning bg-opacity-15 text-dark rounded-pill px-2.5">{{ livePendingCount }} Pending</span>
                        </div>
                        <a href="/approvals/pending" class="btn btn-sm btn-light text-primary fw-bold rounded-pill px-3">
                            View All <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>

                    <!-- Action Toast Feedback -->
                    <div v-if="actionFeedback" class="px-4 pt-3">
                        <div class="alert py-2 px-3 mb-0 rounded-3 small fw-semibold d-flex align-items-center justify-content-between"
                             :class="actionFeedback.type === 'success' ? 'alert-success border-0' : 'alert-danger border-0'">
                            <span><i class="bi me-1.5" :class="actionFeedback.type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill'"></i>{{ actionFeedback.text }}</span>
                            <button type="button" class="btn-close btn-sm" @click="actionFeedback = null" aria-label="Close"></button>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div v-if="pendingItems.length > 0" class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light text-secondary extra-small text-uppercase">
                                    <tr>
                                        <th class="border-0 ps-4 py-2.5">Employee</th>
                                        <th class="border-0 text-center py-2.5">Type</th>
                                        <th class="border-0 py-2.5">Date</th>
                                        <th class="border-0 py-2.5">Details</th>
                                        <th class="border-0 text-end pe-4 py-2.5" style="min-width: 175px;">Quick Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="req in pendingItems" :key="req.uid">
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark small">{{ req.employee_name }}</div>
                                            <div class="extra-small text-muted">#{{ req.employee_code }}</div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge rounded-pill px-2.5 py-1 fw-semibold" :class="getRequestTypeBadge(req.type)">
                                                {{ req.type }}
                                            </span>
                                        </td>
                                        <td class="text-nowrap">
                                            <div class="small fw-semibold text-dark">{{ req.date_formatted }}</div>
                                            <div class="extra-small text-muted">{{ req.created_human }}</div>
                                        </td>
                                        <td>
                                            <div class="small fw-medium text-dark">{{ req.details }}</div>
                                            <div v-if="req.reason" class="extra-small text-muted text-truncate" style="max-width: 220px;" :title="req.reason">
                                                {{ req.reason }}
                                            </div>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="d-inline-flex align-items-center gap-1.5">
                                                <button type="button"
                                                        class="btn btn-sm btn-soft-success rounded-pill px-2.5 py-1 fw-bold"
                                                        :disabled="processingUid === req.uid"
                                                        @click="updateApproval(req, 'Approved')"
                                                        title="Approve Request">
                                                    <span v-if="processingUid === req.uid && processingAction === 'Approved'" class="spinner-border spinner-border-sm"></span>
                                                    <template v-else><i class="bi bi-check-lg me-1"></i>Approve</template>
                                                </button>
                                                <button type="button"
                                                        class="btn btn-sm btn-soft-danger rounded-pill px-2.5 py-1 fw-bold"
                                                        :disabled="processingUid === req.uid"
                                                        @click="updateApproval(req, 'Rejected')"
                                                        title="Reject Request">
                                                    <span v-if="processingUid === req.uid && processingAction === 'Rejected'" class="spinner-border spinner-border-sm"></span>
                                                    <template v-else><i class="bi bi-x-lg"></i></template>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="d-flex flex-column align-items-center justify-content-center py-5 m-3 bg-light rounded-4 border border-dashed">
                            <i class="bi bi-check2-circle text-success fs-1 mb-2"></i>
                            <p class="text-secondary fw-bold m-0">All clear! No pending approval requests.</p>
                        </div>
                    </div>
                </div>

                <!-- Point 4B: Upcoming Calendar Holidays -->
                <div class="card no-hover-lift border-0 shadow-premium rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                        <h5 class="fw-bold m-0"><i class="bi bi-calendar-heart-fill text-danger me-2"></i>Upcoming Holidays</h5>
                        <a href="/calender" class="btn btn-sm btn-light text-primary fw-bold rounded-pill px-3">
                            Calendar <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-3 px-4">
                        <div v-if="payload.upcoming_holidays.length > 0" class="row g-3">
                            <div v-for="hol in payload.upcoming_holidays" :key="hol.id" class="col-12 col-md-6">
                                <div class="d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light bg-opacity-50 h-100">
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        <div class="holiday-date-leaf text-center rounded-3 bg-white border shadow-xs flex-shrink-0">
                                            <div class="holiday-month bg-danger text-white fw-bold">{{ hol.month_short }}</div>
                                            <div class="holiday-day fw-bold text-dark">{{ hol.day_num }}</div>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate" :title="hol.remark">{{ hol.remark }}</div>
                                            <div class="extra-small text-muted">{{ hol.weekday }}</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill px-2.5 py-1 flex-shrink-0 ms-2"
                                          :class="hol.days_away <= 1 ? 'bg-danger text-white' : 'bg-white text-secondary border'">
                                        {{ hol.countdown }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-4 text-muted small">
                            <i class="bi bi-calendar3 fs-4 d-block mb-1 opacity-50"></i>
                            No upcoming holidays scheduled on the calendar.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Point 3 Payroll Readiness Alerts + Point 4C Celebrations -->
            <div class="col-12 col-xl-4 d-flex flex-column gap-4">
                <!-- Point 3: Payroll Readiness & Health Alerts -->
                <div class="card no-hover-lift border-0 shadow-premium rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                        <h5 class="fw-bold m-0"><i class="bi bi-shield-check text-primary me-2"></i>Payroll Readiness</h5>
                        <span v-if="totalHealthIssues > 0" class="badge bg-warning text-dark rounded-pill px-2.5 fw-bold">
                            {{ totalHealthIssues }} Attention
                        </span>
                        <span v-else class="badge bg-success bg-opacity-10 text-success rounded-pill px-2.5 fw-bold">
                            <i class="bi bi-check-circle-fill me-1"></i>Healthy
                        </span>
                    </div>
                    <div class="card-body p-3 px-4 d-flex flex-column gap-2.5">
                        <!-- Shift Coverage Check -->
                        <div class="health-item p-2.5 rounded-3 border" :class="payload.health.unassigned_shifts_count > 0 ? 'bg-warning bg-opacity-10 border-warning border-opacity-25' : 'bg-light border-light'">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2.5">
                                    <i class="bi fs-5" :class="payload.health.unassigned_shifts_count > 0 ? 'bi-exclamation-triangle-fill text-warning' : 'bi-check-circle-fill text-success'"></i>
                                    <div>
                                        <div class="fw-bold small text-dark">Today's Shift Coverage</div>
                                        <div class="extra-small text-muted">
                                            <template v-if="payload.health.unassigned_shifts_count > 0">
                                                {{ payload.health.unassigned_shifts_count }} staff without shift today
                                            </template>
                                            <template v-else>All active staff assigned</template>
                                        </div>
                                    </div>
                                </div>
                                <a v-if="payload.health.unassigned_shifts_count > 0" href="/employee_shift" class="btn btn-xs btn-warning fw-bold rounded-pill px-2.5 py-1 text-dark flex-shrink-0">
                                    Assign
                                </a>
                            </div>
                            <div v-if="payload.health.unassigned_shifts_sample.length > 0" class="mt-1.5 ps-4 extra-small text-secondary">
                                {{ formatSampleNames(payload.health.unassigned_shifts_sample, payload.health.unassigned_shifts_count) }}
                            </div>
                        </div>

                        <!-- Salary Structure Check -->
                        <div class="health-item p-2.5 rounded-3 border" :class="payload.health.missing_salary_count > 0 ? 'bg-danger bg-opacity-10 border-danger border-opacity-25' : 'bg-light border-light'">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2.5">
                                    <i class="bi fs-5" :class="payload.health.missing_salary_count > 0 ? 'bi-exclamation-octagon-fill text-danger' : 'bi-check-circle-fill text-success'"></i>
                                    <div>
                                        <div class="fw-bold small text-dark">Salary / CTC Structure</div>
                                        <div class="extra-small text-muted">
                                            <template v-if="payload.health.missing_salary_count > 0">
                                                {{ payload.health.missing_salary_count }} active staff missing CTC setup
                                            </template>
                                            <template v-else>All active staff configured</template>
                                        </div>
                                    </div>
                                </div>
                                <a v-if="payload.health.missing_salary_count > 0" href="/employee/employee_manager" class="btn btn-xs btn-danger fw-bold rounded-pill px-2.5 py-1 flex-shrink-0">
                                    Configure
                                </a>
                            </div>
                            <div v-if="payload.health.missing_salary_sample.length > 0" class="mt-1.5 ps-4 extra-small text-secondary">
                                {{ formatSampleNames(payload.health.missing_salary_sample, payload.health.missing_salary_count) }}
                            </div>
                        </div>

                        <!-- Bank Account Check -->
                        <div class="health-item p-2.5 rounded-3 border" :class="payload.health.missing_bank_count > 0 ? 'bg-warning bg-opacity-10 border-warning border-opacity-25' : 'bg-light border-light'">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2.5">
                                    <i class="bi fs-5" :class="payload.health.missing_bank_count > 0 ? 'bi-bank text-warning' : 'bi-check-circle-fill text-success'"></i>
                                    <div>
                                        <div class="fw-bold small text-dark">Bank Account Details</div>
                                        <div class="extra-small text-muted">
                                            <template v-if="payload.health.missing_bank_count > 0">
                                                {{ payload.health.missing_bank_count }} active staff missing bank A/C
                                            </template>
                                            <template v-else>Ready for bank payout letters</template>
                                        </div>
                                    </div>
                                </div>
                                <a v-if="payload.health.missing_bank_count > 0" href="/employee/employee_manager" class="btn btn-xs btn-outline-dark fw-bold rounded-pill px-2.5 py-1 flex-shrink-0">
                                    Update
                                </a>
                            </div>
                            <div v-if="payload.health.missing_bank_sample.length > 0" class="mt-1.5 ps-4 extra-small text-secondary">
                                {{ formatSampleNames(payload.health.missing_bank_sample, payload.health.missing_bank_count) }}
                            </div>
                        </div>

                        <!-- Active Loans & Advances Tracker -->
                        <div class="health-item p-2.5 rounded-3 border bg-primary bg-opacity-5 border-primary border-opacity-15">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2.5">
                                    <i class="bi bi-wallet2 fs-5 text-primary"></i>
                                    <div>
                                        <div class="fw-bold small text-dark">Active Loans &amp; EMI</div>
                                        <div class="extra-small text-muted">
                                            {{ payload.health.active_loans_count }} active • ₹{{ formatCurrency(payload.health.monthly_emi_total) }}/mo EMI
                                            <span v-if="payload.health.pending_disbursal_count > 0" class="text-danger fw-semibold">
                                                ({{ payload.health.pending_disbursal_count }} undisbursed)
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <a href="/approvals/loans_and_advance" class="btn btn-xs btn-outline-primary fw-bold rounded-pill px-2.5 py-1 flex-shrink-0">
                                    Manage
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Point 4C: Celebrations This Month (Birthdays + Work Anniversaries) -->
                <div class="card no-hover-lift border-0 shadow-premium rounded-4 overflow-hidden">
                    <div class="card-header bg-white pt-3 pb-0 px-4 border-bottom">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h5 class="fw-bold m-0"><i class="bi bi-stars text-warning me-2"></i>{{ payload.month_name }} Celebrations</h5>
                        </div>
                        <div role="tablist" aria-label="Monthly celebrations" class="celebration-tablist d-flex gap-3">
                            <button type="button"
                                    id="tab-birthdays"
                                    role="tab"
                                    class="celebration-tab"
                                    :aria-selected="activeTab === 'birthdays' ? 'true' : 'false'"
                                    :tabindex="activeTab === 'birthdays' ? 0 : -1"
                                    @click="activeTab = 'birthdays'"
                                    @keydown.right.prevent="switchCelebrationTab('anniversaries')"
                                    @keydown.left.prevent="switchCelebrationTab('anniversaries')">
                                <i class="bi bi-cake2-fill me-1.5 text-primary"></i>Birthdays ({{ payload.birthdays.length }})
                            </button>
                            <button type="button"
                                    id="tab-anniversaries"
                                    role="tab"
                                    class="celebration-tab"
                                    :aria-selected="activeTab === 'anniversaries' ? 'true' : 'false'"
                                    :tabindex="activeTab === 'anniversaries' ? 0 : -1"
                                    @click="activeTab = 'anniversaries'"
                                    @keydown.right.prevent="switchCelebrationTab('birthdays')"
                                    @keydown.left.prevent="switchCelebrationTab('birthdays')">
                                <i class="bi bi-award-fill me-1.5 text-success"></i>Anniversaries ({{ payload.anniversaries.length }})
                            </button>
                        </div>
                    </div>

                    <div class="card-body p-3 px-4">
                        <!-- Birthdays Panel -->
                        <div role="tabpanel" aria-labelledby="tab-birthdays" :hidden="activeTab !== 'birthdays'">
                            <div v-if="payload.birthdays.length > 0" class="celebration-scroll custom-scrollbar d-flex flex-column gap-2.5">
                                <div v-for="b in payload.birthdays" :key="'b-'+b.id"
                                     class="d-flex align-items-center justify-content-between p-2 rounded-3 transition-all"
                                     :class="b.is_today ? 'bg-primary bg-opacity-10 border border-primary border-opacity-25' : 'hover-light'">
                                    <div class="d-flex align-items-center gap-2.5 min-w-0">
                                        <div class="avatar-circle bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0">
                                            <img v-if="b.photo_url && !brokenPhotos['b-'+b.id]"
                                                 :src="b.photo_url"
                                                 :alt="b.name"
                                                 @error="brokenPhotos['b-'+b.id] = true"
                                                 class="rounded-circle w-100 h-100 object-fit-cover shadow-xs">
                                            <span v-else>{{ b.initials }}</span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate">{{ b.name }}</div>
                                            <div class="extra-small text-muted">#{{ b.code }}</div>
                                        </div>
                                    </div>
                                    <span v-if="b.is_today" class="badge bg-primary text-white rounded-pill px-2.5 py-1 flex-shrink-0 ms-2">
                                        🎂 Today!
                                    </span>
                                    <span v-else class="badge bg-light text-primary border rounded-pill px-2.5 py-1 flex-shrink-0 ms-2">
                                        {{ b.date_badge }}
                                    </span>
                                </div>
                            </div>
                            <div v-else class="text-center py-4 text-muted small">
                                No employee birthdays in {{ payload.month_name }}.
                            </div>
                        </div>

                        <!-- Work Anniversaries Panel -->
                        <div role="tabpanel" aria-labelledby="tab-anniversaries" :hidden="activeTab !== 'anniversaries'">
                            <div v-if="payload.anniversaries.length > 0" class="celebration-scroll custom-scrollbar d-flex flex-column gap-2.5">
                                <div v-for="a in payload.anniversaries" :key="'a-'+a.id"
                                     class="d-flex align-items-center justify-content-between p-2 rounded-3 transition-all"
                                     :class="a.is_today ? 'bg-success bg-opacity-10 border border-success border-opacity-25' : 'hover-light'">
                                    <div class="d-flex align-items-center gap-2.5 min-w-0">
                                        <div class="avatar-circle bg-success bg-opacity-10 text-success fw-bold d-flex align-items-center justify-content-center flex-shrink-0">
                                            <img v-if="a.photo_url && !brokenPhotos['a-'+a.id]"
                                                 :src="a.photo_url"
                                                 :alt="a.name"
                                                 @error="brokenPhotos['a-'+a.id] = true"
                                                 class="rounded-circle w-100 h-100 object-fit-cover shadow-xs">
                                            <span v-else>{{ a.initials }}</span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate">{{ a.name }}</div>
                                            <div class="extra-small text-muted">#{{ a.code }} • {{ a.date_badge }}</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill px-2.5 py-1 flex-shrink-0 ms-2"
                                          :class="a.is_today ? 'bg-success text-white' : 'bg-success bg-opacity-10 text-success border border-success border-opacity-25'">
                                        {{ a.is_today ? '🎉 ' + a.years_label + ' Today!' : a.years_label }}
                                    </span>
                                </div>
                            </div>
                            <div v-else class="text-center py-4 text-muted small">
                                No work anniversaries in {{ payload.month_name }}.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';

export default {
    props: {
        payload: {
            type: Object,
            required: true,
        },
    },
    data() {
        return {
            pendingItems: [...(this.payload.recent_pending || [])],
            livePendingCount: this.payload.stats?.pending_count || 0,
            liveBreakdown: { ...(this.payload.stats?.pending_breakdown || { leave: 0, time: 0, short: 0, overtime: 0 }) },
            processingUid: null,
            processingAction: null,
            actionFeedback: null,
            activeTab: (this.payload.birthdays?.length === 0 && this.payload.anniversaries?.length > 0) ? 'anniversaries' : 'birthdays',
            brokenPhotos: {},
        };
    },
    computed: {
        attendanceRate() {
            const total = this.payload.stats?.total_employees || 0;
            if (!total) return 0;
            return Math.round(((this.payload.stats?.present || 0) / total) * 100);
        },
        dayStatusClass() {
            switch (this.payload.day_status?.type) {
                case 'Holiday': return 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25';
                case 'Weekoff': return 'bg-warning bg-opacity-15 text-dark border border-warning border-opacity-25';
                case 'Halfday': return 'bg-info bg-opacity-10 text-info border border-info border-opacity-25';
                default: return 'bg-success bg-opacity-10 text-success border border-success border-opacity-25';
            }
        },
        dayStatusIcon() {
            switch (this.payload.day_status?.type) {
                case 'Holiday': return 'bi-gift-fill';
                case 'Weekoff': return 'bi-house-door-fill';
                case 'Halfday': return 'bi-sun-fill';
                default: return 'bi-check-circle-fill';
            }
        },
        totalHealthIssues() {
            const h = this.payload.health || {};
            return (h.unassigned_shifts_count > 0 ? 1 : 0) +
                   (h.missing_salary_count > 0 ? 1 : 0) +
                   (h.missing_bank_count > 0 ? 1 : 0);
        },
    },
    methods: {
        formatCurrency(val) {
            return Number(val || 0).toLocaleString('en-IN');
        },
        formatSampleNames(sampleList, totalCount) {
            const names = sampleList.map(s => s.name).join(', ');
            const extra = totalCount - sampleList.length;
            return extra > 0 ? `${names} +${extra} more` : names;
        },
        getRequestTypeBadge(type) {
            switch (type) {
                case 'Leave': return 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25';
                case 'Time Update': return 'bg-info bg-opacity-10 text-dark border border-info border-opacity-25';
                case 'Short Leave': return 'bg-warning bg-opacity-15 text-dark border border-warning border-opacity-25';
                case 'Overtime': return 'bg-success bg-opacity-10 text-success border border-success border-opacity-25';
                default: return 'bg-light text-dark border';
            }
        },
        switchCelebrationTab(target) {
            this.activeTab = target;
            this.$nextTick(() => {
                const btn = document.getElementById(target === 'birthdays' ? 'tab-birthdays' : 'tab-anniversaries');
                if (btn) btn.focus();
            });
        },
        updateApproval(req, status) {
            this.processingUid = req.uid;
            this.processingAction = status;
            this.actionFeedback = null;

            axios.post('/approvals/pending/updateStatus', {
                id: req.id,
                type: req.type,
                status: status,
            }).then(() => {
                this.pendingItems = this.pendingItems.filter(item => item.uid !== req.uid);
                this.livePendingCount = Math.max(0, this.livePendingCount - 1);

                if (req.type === 'Leave' && this.liveBreakdown.leave > 0) this.liveBreakdown.leave--;
                else if (req.type === 'Time Update' && this.liveBreakdown.time > 0) this.liveBreakdown.time--;
                else if (req.type === 'Short Leave' && this.liveBreakdown.short > 0) this.liveBreakdown.short--;
                else if (req.type === 'Overtime' && this.liveBreakdown.overtime > 0) this.liveBreakdown.overtime--;

                this.actionFeedback = {
                    type: 'success',
                    text: `${req.employee_name}'s ${req.type} request (${req.date_formatted}) was ${status.toLowerCase()}.`,
                };
            }).catch(() => {
                this.actionFeedback = {
                    type: 'error',
                    text: `Could not update ${req.employee_name}'s request. Please try again.`,
                };
            }).finally(() => {
                this.processingUid = null;
                this.processingAction = null;
            });
        },
    },
};
</script>

<style scoped lang="scss">
.extra-small { font-size: 0.74rem; }
.letter-spacing-1 { letter-spacing: 0.6px; }
.p-3\.5 { padding: 1.1rem !important; }
.p-2\.5 { padding: 0.65rem !important; }
.py-2\.5 { padding-top: 0.65rem !important; padding-bottom: 0.65rem !important; }
.px-2\.5 { padding-left: 0.65rem !important; padding-right: 0.65rem !important; }
.gap-1\.5 { gap: 0.375rem !important; }
.gap-2\.5 { gap: 0.65rem !important; }
.mt-1\.5 { margin-top: 0.375rem !important; }
.me-1\.5 { margin-right: 0.375rem !important; }
.me-0\.5 { margin-right: 0.15rem !important; }

.no-hover-lift:hover {
    transform: none !important;
}

.kpi-card {
    border-radius: 1rem;
    transition: transform 0.2s ease, box-shadow 0.2s ease;

    &:hover {
        transform: translateY(-3px);
        .kpi-arrow {
            transform: translate(2px, -2px);
            color: var(--bs-primary) !important;
        }
    }
}

.kpi-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.kpi-arrow {
    transition: transform 0.2s ease, color 0.2s ease;
}

.btn-soft-success {
    background-color: #ecfdf5;
    color: #059669;
    border: 1px solid rgba(5, 150, 105, 0.2);

    &:hover:not(:disabled) {
        background-color: #059669;
        color: #ffffff;
    }
}

.btn-soft-danger {
    background-color: #fef2f2;
    color: #dc2626;
    border: 1px solid rgba(220, 38, 38, 0.2);

    &:hover:not(:disabled) {
        background-color: #dc2626;
        color: #ffffff;
    }
}

.holiday-date-leaf {
    width: 46px;
    overflow: hidden;

    .holiday-month {
        font-size: 0.62rem;
        padding: 2px 0;
        letter-spacing: 0.5px;
    }

    .holiday-day {
        font-size: 1rem;
        padding: 3px 0;
        line-height: 1.2;
    }
}

.celebration-tablist {
    overflow-x: auto;
    scrollbar-width: none;

    &::-webkit-scrollbar {
        display: none;
    }
}

.celebration-tab {
    position: relative;
    background: transparent;
    border: none;
    padding: 0.5rem 0.25rem 0.7rem;
    font-size: 0.84rem;
    font-weight: 600;
    color: #6c757d;
    white-space: nowrap;
    flex: none;
    cursor: pointer;

    &[aria-selected="true"] {
        color: var(--bs-primary);

        &::after {
            content: "";
            position: absolute;
            inset: auto 0 0;
            border-bottom: 3px solid var(--bs-primary);
            border-radius: 3px 3px 0 0;
        }
    }
}

.celebration-scroll {
    max-height: 290px;
    overflow-y: auto;
}

.avatar-circle {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    font-size: 0.8rem;
}

.hover-light:hover {
    background-color: #f8fafc;
}

.btn-xs {
    font-size: 0.74rem;
}
</style>
