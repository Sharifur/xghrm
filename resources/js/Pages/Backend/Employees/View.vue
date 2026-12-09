<template>
    <div class="row">
        <div class="col-lg-12">
            <div class="dashboard-settings margin-top-40">
                <div class="header-wrap d-flex justify-content-between">
                    <div class="top-part margin-bottom-40">
                        <h2 class="dashboards-title margin-bottom-10">{{ employeeDetails.name }} Details - <small>{{employeeDetails.category?.title}}</small> </h2>
                        <h4 v-if="!isProjectManager">Salary : {{employeeDetails.salary}}BDT  - <span class="alert" :class="employeeDetails.status === 1 ? 'alert-success' : 'alert-danger'">{{employeeStatus(employeeDetails.status)}}</span></h4>
                        <h4 v-else><span class="alert" :class="employeeDetails.status === 1 ? 'alert-success' : 'alert-danger'">{{employeeStatus(employeeDetails.status)}}</span></h4>
                    </div>
                    <div class="btn-wrp">
                        <Link v-if="!isProjectManager" :href="route('admin.employee.all')" class="btn btn-secondary mr-3">All Employee</Link>
                        <Link :href="route('admin.employee.edit',employeeDetails.id)" class="btn btn-warning">Edit Details</Link>
                    </div>
                </div>

                <ul class="nav nav-tabs margin-bottom-30">
                    <li class="nav-item">
                        <button class="nav-link" :class="{active: activeTab === 'profile'}" type="button" @click="activeTab = 'profile'">
                            Profile
                        </button>
                    </li>
                    <li class="nav-item" v-if="leaveSummary">
                        <button class="nav-link" :class="{active: activeTab === 'leave'}" type="button" @click="activeTab = 'leave'">
                            Leave Summary ({{ leaveSummary.label }})
                        </button>
                    </li>
                </ul>

                <div v-if="activeTab === 'profile'">
                    <div class="table-responsive">
                        <table class="table table-default table-stripped">
                            <tbody>
                            <tr>
                                <td>ID</td>
                                <td>{{employeeDetails.id}}</td>
                            </tr>
                            <tr>
                                <td>Join Date</td>
                                <td>{{employeeDetails.joinDate}}</td>
                            </tr>
                            <tr>
                                <td>Name</td>
                                <td>{{employeeDetails.name}}</td>
                            </tr>
                            <tr>
                                <td>Email</td>
                                <td>{{employeeDetails.email}}</td>
                            </tr>
                            <tr>
                                <td>Mobile Number</td>
                                <td>{{employeeDetails.mobile}}</td>
                            </tr>
                            <tr>
                                <td>Emergency Number</td>
                                <td>{{employeeDetails.emergencyNumber}}</td>
                            </tr>
                            <tr>
                                <td>Address</td>
                                <td>{{employeeDetails.address}}</td>
                            </tr>
                            <tr>
                                <td>Date Of Birth</td>
                                <td>{{employeeDetails.joinDate}}</td>
                            </tr>
                            <tr>
                                <td>Personal Information (NID/Passport)</td>
                                <td>{{employeeDetails.personalInfo}}</td>
                            </tr>
                            <tr v-if="!isProjectManager">
                                <td>Payment Info</td>
                                <td>{{employeeDetails.paymentInfo}}</td>
                            </tr>
                            <tr>
                                <td>Image</td>
                                <td>//image will show here</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div v-if="leaveSummary && activeTab === 'leave'">
                    <div class="d-flex justify-content-between align-items-center flex-wrap margin-bottom-30">
                        <h4 class="mb-0">Leave Summary</h4>
                        <div class="d-flex align-items-center gap-2">
                            <label class="mb-0">Fiscal Year</label>
                            <select class="form-control" style="min-width: 180px;" v-model="selectedFiscalYear" @change="changeFiscalYear">
                                <option v-for="year in fiscalYears" :key="year.value" :value="year.value">
                                    {{ year.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="row margin-bottom-30">
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card p-3">
                                <span class="text-muted">Total Leave</span>
                                <h3 class="mb-0">{{ leaveSummary.totals.total }} days</h3>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card p-3">
                                <span class="text-muted">Leave</span>
                                <h3 class="mb-0">{{ leaveSummary.totals.leave }} days</h3>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card p-3">
                                <span class="text-muted">Sick Leave</span>
                                <h3 class="mb-0">{{ leaveSummary.totals.sick_leave }} days</h3>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card p-3">
                                <span class="text-muted">Paid Leave</span>
                                <h3 class="mb-0">{{ leaveSummary.totals.paid_leave }} days</h3>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card p-3">
                                <span class="text-muted">Work From Home</span>
                                <h3 class="mb-0">{{ leaveSummary.totals.work_from_home }} days</h3>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-stripped">
                            <thead>
                            <tr>
                                <th>Month</th>
                                <th>Leave</th>
                                <th>Sick Leave</th>
                                <th>Paid Leave</th>
                                <th>Work From Home</th>
                                <th>Total Leave</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr v-for="month in leaveSummary.months" :key="month.month">
                                <td>{{ month.label }}</td>
                                <td>{{ month.leave }}</td>
                                <td>{{ month.sick_leave }}</td>
                                <td>{{ month.paid_leave }}</td>
                                <td>{{ month.work_from_home }}</td>
                                <td><strong>{{ month.total }}</strong></td>
                            </tr>
                            </tbody>
                            <tfoot>
                            <tr>
                                <th>Fiscal Year Total</th>
                                <th>{{ leaveSummary.totals.leave }}</th>
                                <th>{{ leaveSummary.totals.sick_leave }}</th>
                                <th>{{ leaveSummary.totals.paid_leave }}</th>
                                <th>{{ leaveSummary.totals.work_from_home }}</th>
                                <th>{{ leaveSummary.totals.total }}</th>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                    <p class="text-muted small">
                        Approved leave records from {{ leaveSummary.start }} to {{ leaveSummary.end }}.
                        Total leave includes leave, sick leave and paid leave; work from home is shown separately.
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import {Link,router,usePage} from "@inertiajs/inertia-vue3";
import AdminMaster from "@/Layouts/AdminMaster.vue";

export default {
    name: "View",
    layout: AdminMaster,
    components:{
        Link
    },
    data(){
        return {
            activeTab: 'profile',
            selectedFiscalYear: usePage().props.value.selectedFiscalYear,
            employeeDetails : usePage().props.value.employeeDetails,
        }
    },
    computed:{
        leaveSummary(){
            return usePage().props.value.leaveSummary;
        },
        fiscalYears(){
            return usePage().props.value.fiscalYears || [];
        },
        isProjectManager(){
            return usePage().props.value.auth?.user?.role === 'project-manager';
        }
    },
    methods:{
         employeeStatus(status){
            return status === 1 ? 'Working' : 'Left Job';
        },
        changeFiscalYear(){
            router.get(route('admin.employee.view', this.employeeDetails.id), {
                fy: this.selectedFiscalYear,
            }, {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    this.activeTab = 'leave';
                },
            });
        }
    }
}
</script>
