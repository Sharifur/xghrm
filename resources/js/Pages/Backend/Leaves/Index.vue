<template>
    <Head title="All Leaves"/>
    <div class="row">
        <div class="col-lg-12">
            <div class="dashboard-settings margin-top-40 margin-bottom-30">
                <div class="header-wrap d-flex justify-content-between">
                    <h2 class="dashboards-title margin-bottom-40">All Leaves</h2>
                    <div class="btn-wrapper">
                        <BsModalButton target="requestLeaveModal" button-class="btn btn-success m-1">Request Leave (Pending)</BsModalButton>
                        <BsModalButton target="addnewcategory" button-class="btn btn-info m-1">Add Approved Leave</BsModalButton>
                    </div>
                </div>
                <FlashMsg class="mb-4"/>
                <form class="filter_form" @submit.prevent>
                    <BsSelect title="Employee" :options="filterEmployeesList()" v-model="filterData.employee"/>
                    <BsSelect title="Type" :options="attendanceTypes" v-model="filterData.type"/>
                    <div class="d-flex align-items-end gap-2 mb-3">
                        <BsButton button-text="Filter" button-type="submit" @click="filterFormSubmit"
                                  :disabled="filterData.processing" classes="btn btn-primary m-1"/>
                        <Link class="btn btn-secondary m-1" :href="route('admin.leaves.all')">Reset</Link>
                    </div>
                </form>
                <div class="table-wrap table-responsive">
                    <table class="table table-light">
                        <thead>
                            <th>ID</th>
                            <th>Employee Name</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </thead>
                        <tbody>
                            <tr v-for="attendant in attendancesData()" v-bind:key="attendant.id">
                                <td>{{attendant.id}}</td>
                                <td>{{ attendant.employee?.name || attendant.name }}</td>
                                <td><span class="alert text-capitalize" :class="attendant.type === 'C/In' ? 'alert-success' : 'alert-danger'">{{attendant.type.replace('-',' ')}}</span></td>
                                <td>{{readableDateFormat(attendant.date_time)}}</td>
                                <td>
                                    <span class="alert" :class="attendant.status === 1 ? 'alert-success' : 'alert-warning'">
                                        {{ attendant.status === 1 ? 'Approved' : 'Pending' }}
                                    </span>
                                </td>
                                <td>
                                    <Link v-if="attendant.status === 0" @click="approveItem(attendant)" class="btn btn-success m-2"><i class="fas fa-check"></i></Link>
                                    <Link @click="deleteItem(attendant)" class="btn btn-danger m-2"><i class="fas fa-trash"></i></Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <Pagination :links="attendancesLink()"/>
            </div>
        </div>
    </div>

<BsModal modal-title="Add New Attendance Log" modal-id="addnewcategory" modal-size="modal-md">
    <BreezeValidationErrors class="mb-4" />
    <form @submit.prevent>
        <BsSelect title="Employee" :options="employeesList()" v-model="newLogData.employee_id"/>
        <BsSelect title="Status" :options="attendanceTypes" v-model="newLogData.type"/>
        <div class="single-info-input margin-top-30">
            <label class="info-title">Date Time</label>
            <VueDatePicker v-model="newLogData.date_time"/>
        </div>
        <BsButton button-text="Submit" button-type="submit" @click="addAttendanceLogFormSubmit" :disabled="newLogData.processing"/>

    </form>
</BsModal>

<BsModal modal-title="Request Leave on Behalf of Employee" modal-id="requestLeaveModal" modal-size="modal-md">
    <BreezeValidationErrors class="mb-4" />
    <p class="text-muted">
        This creates a pending leave request for the selected employee. You can approve it from the list below.
    </p>
    <form @submit.prevent>
        <BsSelect title="Employee*" :options="employeesList()" v-model="requestForm.employee_id"/>
        <BsSelect title="Type*" :options="attendanceTypes" v-model="requestForm.type"/>
        <div class="single-info-input margin-top-30">
            <label class="info-title">Start Date*</label>
            <VueDatePicker v-model="requestForm.date_time"/>
        </div>
        <div class="single-info-input margin-top-30">
            <label class="info-title">End Date (optional)</label>
            <VueDatePicker v-model="requestForm.end_date"/>
        </div>
        <BsButton button-text="Send Request" button-type="submit" @click="requestLeaveFormSubmit" :disabled="requestForm.processing"/>
    </form>
</BsModal>

</template>

<script>
import AdminMaster from "@/Layouts/AdminMaster.vue";
import {Link,usePage,useForm,Head} from "@inertiajs/inertia-vue3";
import Pagination from "@/Components/Pagination.vue";
import Swal from "sweetalert2";
import BsModal from "@/Components/BsModal.vue";
import BsModalButton from "@/Components/BsModalButton.vue";
import BsInput from "@/Components/BsForm/Input.vue";
import BsSelect from "@/Components/BsForm/Select.vue";
import BsButton from "@/Components/BsForm/Button.vue";
import BreezeValidationErrors from '@/Components/ValidationErrors.vue'
import FlashMsg from "@/Components/FlashMsg.vue";
import Datepicker from "vue3-datepicker";
import VueDatePicker from "@vuepic/vue-datepicker";

export default {
    name: "Index",
    layout: AdminMaster,
    components:{
        Pagination,
        Link,
        usePage,
        BsModal,
        BsModalButton,
        BsInput,
        BsSelect,
        BsButton,
        BreezeValidationErrors,
        FlashMsg,
        Datepicker,
        Head,
        VueDatePicker
    },
    setup(){

        const attendanceTypes = [
            {label: 'Leave' , value: 'leave'},
            {label: 'Sick Leave' , value: 'sick-leave'},
            {label: 'Paid Leave' , value: 'paid-leave'},
            {label: 'Work From Home' , value: 'work-from-home'},
        ];

        const newLogData = useForm({
            employee_id: null,
            type: null,
            date_time: null
        });

        const requestForm = useForm({
            employee_id: null,
            type: null,
            date_time: null,
            end_date: null
        });

        const filterData = useForm({
            employee: usePage().props.value.employee ?? null,
            type: usePage().props.value.type ?? null,
        });

        function hideModal(id) {
            const element = document.getElementById(id);
            if (element && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(element).hide();
            }
        }

        function toDateString(value) {
            if (!value) {
                return null;
            }
            if (typeof value === 'string') {
                return value.substring(0, 10);
            }
            const date = new Date(value);
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${date.getFullYear()}-${month}-${day}`;
        }

        function attendancesData(){
            return usePage().props.value.attendance_logs.data;
        }
        function attendancesLink(){
            return usePage().props.value.attendance_logs.links;
        }
        function deleteItem(item){
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    useForm({
                        id: item.id
                    }).post(route('admin.employee.attendance.logs.delete'),{
                        onSuccess: () => {
                            Swal.fire('Deleted','item removed from system','warning');
                        }
                    });
                }
            })

        }
        function addAttendanceLogFormSubmit(){
            newLogData.transform((data) => ({
                ...data,
                date_time: toDateString(data.date_time),
            }));
            newLogData.post(route('admin.employee.attendance.log.add'),{
                onSuccess: (response) => {
                    Swal.fire('Success','new attendance log added','success');
                    newLogData.reset( 'employee_id','type','date_time','name');
                    hideModal('addnewcategory');
                }
            })
        }
        function requestLeaveFormSubmit(){
            requestForm.transform((data) => ({
                ...data,
                date_time: toDateString(data.date_time),
                end_date: data.end_date ? toDateString(data.end_date) : null,
            }));
            requestForm.post(route('admin.leaves.request'),{
                preserveScroll: true,
                onSuccess: () => {
                    hideModal('requestLeaveModal');
                    requestForm.reset('employee_id','type','date_time','end_date');
                }
            })
        }
        function approveItem(item){
            Swal.fire({
                title: 'Approve this request?',
                text: "The employee will be notified.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, approve it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    useForm({
                        id: item.id
                    }).post(route('admin.employee.attendance.logs.approve'),{
                        onSuccess: () => {
                            Swal.fire('Approved','request approved','success');
                        }
                    });
                }
            })
        }
        function employeesList(){
            return usePage().props.value.employees
        }
        function filterEmployeesList(){
            return usePage().props.value.filterEmployees
        }
        function filterFormSubmit(){
            filterData.get(route('admin.leaves.all'), {
                preserveScroll: true,
            });
        }


        return {
            attendancesData,
            attendancesLink,
            deleteItem,
            addAttendanceLogFormSubmit,
            requestLeaveFormSubmit,
            approveItem,
            attendanceTypes,
            newLogData,
            requestForm,
            employeesList,
            filterEmployeesList,
            filterData,
            filterFormSubmit
        }
    }
}
</script>
