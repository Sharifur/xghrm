<template>
    <Head title="Admins &amp; Roles"/>
    <div class="row">
        <div class="col-lg-12">
            <div class="dashboard-settings margin-top-40">
                <div class="header-wrap d-flex justify-content-between">
                    <h2 class="dashboards-title margin-bottom-40">Admins &amp; Roles</h2>
                    <div class="btn-wrp">
                        <BsModalButton target="adminCreateModal" button-class="btn btn-secondary" @click="resetCreateForm">
                            Add New Admin
                        </BsModalButton>
                    </div>
                </div>

                <FlashMsg class="mb-4"/>

                <div class="table-responsive">
                    <table class="table table-stripped">
                        <thead>
                        <tr>
                            <th>Id</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr v-for="admin in adminsData()" :key="admin.id">
                            <td>{{ admin.id }}</td>
                            <td>
                                {{ admin.name }}
                                <span v-if="admin.id === currentAdminId" class="badge bg-secondary ms-2">You</span>
                            </td>
                            <td>{{ admin.username }}</td>
                            <td>{{ admin.email }}</td>
                            <td>
                                <span class="badge" :class="admin.role === 'project-manager' ? 'bg-info' : 'bg-primary'">
                                    {{ roleLabel(admin.role) }}
                                </span>
                            </td>
                            <td>{{ formatDate(admin.created_at) }}</td>
                            <td>
                                <DropdownButtons title="Actions">
                                    <BsModalButton
                                        v-if="admin.id !== currentAdminId"
                                        target="adminRoleModal"
                                        button-class="dropdown-item"
                                        @click="openRoleModal(admin)">
                                        Change Role
                                    </BsModalButton>
                                    <BsModalButton
                                        target="adminPasswordModal"
                                        button-class="dropdown-item"
                                        @click="openPasswordModal(admin)">
                                        Reset Password
                                    </BsModalButton>
                                    <Link
                                        v-if="admin.id !== currentAdminId"
                                        class="dropdown-item"
                                        @click="deleteAdmin(admin)">
                                        Delete
                                    </Link>
                                </DropdownButtons>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
                <Pagination :links="adminsLinks()"/>
            </div>
        </div>
    </div>

    <BsModal modal-title="Add New Admin" modal-id="adminCreateModal" modal-size="modal-md">
        <ValidationErrors class="mb-4"/>
        <form @submit.prevent>
            <BsInput type="text" title="Name*" v-model="createForm.name"/>
            <BsInput type="text" title="Username*" v-model="createForm.username"/>
            <BsInput type="email" title="Email*" v-model="createForm.email"/>
            <BsInput type="text" title="Mobile" v-model="createForm.mobile"/>
            <BsSelect title="Role*" :options="rolesList()" v-model="createForm.role"/>
            <BsInput type="password" title="Password*" v-model="createForm.password"/>
            <BsInput type="password" title="Confirm Password*" v-model="createForm.password_confirmation"/>
            <BsButton
                button-text="Create Admin"
                button-type="submit"
                @click="createAdmin"
                :disabled="createForm.processing"/>
        </form>
    </BsModal>

    <BsModal modal-title="Change Role" modal-id="adminRoleModal" modal-size="modal-sm">
        <ValidationErrors class="mb-4"/>
        <form @submit.prevent>
            <p class="mb-0">
                Change role for <strong>{{ selectedAdmin.name }}</strong>
                <small class="text-muted">({{ selectedAdmin.username }})</small>
            </p>
            <BsSelect title="Role*" :options="rolesList()" v-model="roleForm.role"/>
            <BsButton
                button-text="Save Role"
                button-type="submit"
                @click="updateRole"
                :disabled="roleForm.processing"/>
        </form>
    </BsModal>

    <BsModal modal-title="Reset Password" modal-id="adminPasswordModal" modal-size="modal-md">
        <ValidationErrors class="mb-4"/>
        <form @submit.prevent>
            <p class="mb-0">
                Set a new password for <strong>{{ selectedAdmin.name }}</strong>
                <small class="text-muted">({{ selectedAdmin.username }})</small>
            </p>
            <BsInput type="password" title="New Password*" v-model="passwordForm.password"/>
            <BsInput type="password" title="Confirm Password*" v-model="passwordForm.password_confirmation"/>
            <BsButton
                button-text="Update Password"
                button-type="submit"
                @click="updatePassword"
                :disabled="passwordForm.processing"/>
        </form>
    </BsModal>
</template>

<script>
import AdminMaster from "@/Layouts/AdminMaster.vue";
import {Head, Link, useForm, usePage} from "@inertiajs/inertia-vue3";
import Pagination from "@/Components/Pagination.vue";
import FlashMsg from "@/Components/FlashMsg.vue";
import ValidationErrors from "@/Components/ValidationErrors.vue";
import DropdownButtons from "@/Components/DropdownButtons.vue";
import BsModal from "@/Components/BsModal.vue";
import BsModalButton from "@/Components/BsModalButton.vue";
import BsInput from "@/Components/BsForm/Input.vue";
import BsSelect from "@/Components/BsForm/Select.vue";
import BsButton from "@/Components/BsForm/Button.vue";
import Swal from "sweetalert2";
import {reactive} from "vue";

export default {
    name: "AdminManage",
    layout: AdminMaster,
    components: {
        Head,
        Link,
        Pagination,
        FlashMsg,
        ValidationErrors,
        DropdownButtons,
        BsModal,
        BsModalButton,
        BsInput,
        BsSelect,
        BsButton,
    },
    setup() {
        const page = usePage();

        const currentAdminId = page.props.value.currentAdminId;
        const selectedAdmin = reactive({id: null, name: '', username: ''});
        const roles = page.props.value.roles;

        const createForm = useForm({
            name: '',
            username: '',
            email: '',
            mobile: '',
            role: 'project-manager',
            password: '',
            password_confirmation: '',
        });

        const roleForm = useForm({
            id: null,
            role: null,
        });

        const passwordForm = useForm({
            id: null,
            password: '',
            password_confirmation: '',
        });

        function adminsData() {
            return page.props.value.admins.data;
        }

        function adminsLinks() {
            return page.props.value.admins.links;
        }

        function rolesList() {
            return roles;
        }

        function roleLabel(value) {
            const role = roles.find(item => item.value === value);
            return role ? role.label : value;
        }

        function formatDate(value) {
            if (!value) {
                return '-';
            }
            return new Date(value).toLocaleDateString();
        }

        function resetCreateForm() {
            createForm.reset('name', 'username', 'email', 'mobile', 'password', 'password_confirmation');
            createForm.role = 'project-manager';
            createForm.clearErrors();
        }

        function openRoleModal(admin) {
            selectedAdmin.id = admin.id;
            selectedAdmin.name = admin.name;
            selectedAdmin.username = admin.username;
            roleForm.id = admin.id;
            roleForm.role = admin.role;
            roleForm.clearErrors();
        }

        function openPasswordModal(admin) {
            selectedAdmin.id = admin.id;
            selectedAdmin.name = admin.name;
            selectedAdmin.username = admin.username;
            passwordForm.reset('password', 'password_confirmation');
            passwordForm.id = admin.id;
            passwordForm.clearErrors();
        }

        function hideModal(id) {
            const element = document.getElementById(id);
            if (element && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(element).hide();
            }
        }

        function createAdmin() {
            createForm.post(route('admin.admins.store'), {
                preserveScroll: true,
                onSuccess: () => {
                    hideModal('adminCreateModal');
                    resetCreateForm();
                },
            });
        }

        function updateRole() {
            roleForm.post(route('admin.admins.role'), {
                preserveScroll: true,
                onSuccess: () => {
                    hideModal('adminRoleModal');
                },
            });
        }

        function updatePassword() {
            passwordForm.post(route('admin.admins.password'), {
                preserveScroll: true,
                onSuccess: () => {
                    hideModal('adminPasswordModal');
                    passwordForm.reset('password', 'password_confirmation');
                },
            });
        }

        function deleteAdmin(admin) {
            Swal.fire({
                title: 'Delete this admin?',
                text: `Remove access for ${admin.name} (${admin.username}). This cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!',
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                useForm({id: admin.id}).post(route('admin.admins.delete'), {
                    preserveScroll: true,
                    onError: (errors) => {
                        Swal.fire('Cannot delete', Object.values(errors)[0] || 'Something went wrong.', 'error');
                    },
                });
            });
        }

        return {
            currentAdminId,
            selectedAdmin,
            createForm,
            roleForm,
            passwordForm,
            adminsData,
            adminsLinks,
            rolesList,
            roleLabel,
            formatDate,
            resetCreateForm,
            openRoleModal,
            openPasswordModal,
            createAdmin,
            updateRole,
            updatePassword,
            deleteAdmin,
        };
    },
};
</script>
