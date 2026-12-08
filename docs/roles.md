# Admin roles

The admin panel supports two roles, stored in `admins.role`:

| Role | Value |
| --- | --- |
| Admin (full access) | `admin` |
| Project Manager | `project-manager` |

Existing admin accounts were assigned `admin` by the migration.

## Project Manager permissions

Allowed:

- Dashboard
- Employees: view and edit basic details, convert to a user account (employee list and adding new employees are admin-only)
- Attendance reports, attendance logs, attendance requests, attendance check
- Leaves: add leave/sick leave/paid leave/work-from-home, request leave on behalf of an employee (pending), and approve requests

Blocked (admin only):

- Finance module
- Salary slips and monthly salary report
- Advance salary
- Employee categories
- Employee list and adding new employees
- Employee delete
- Users management
- Notices, settings, API applications

Project managers never receive or submit employee `salary` / `paymentInfo`:

- The create form stores salary `0` and no payment information.
- The edit form hides those fields and the server ignores any submitted values.
- Employee lists, profiles and attendance detail responses hide salary/payment data.

## Managing roles

### From the dashboard

Full admins can open **Admins & Roles** in the sidebar (`/admin-home/admins/all`) and:

- create a new admin or project manager account
- change another admin's role
- reset a password
- delete an admin

Safeguards: you cannot change/delete your own account, and at least one full admin must remain.

### From the command line

Create an admin account:

```bash
php artisan admin:create "Jane Doe" jane.doe jane@example.com "strong-password" --role=project-manager
```

Change an existing account's role (username or email):

```bash
php artisan admin:role jane.doe project-manager
php artisan admin:role jane.doe admin
```

Both commands validate the role against `App\Models\Admin::ROLES`.
