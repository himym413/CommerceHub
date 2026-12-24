import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
} from '@/components/ui/card';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { toast } from '@/components/ui/toast';
import AdminLayout from '@/layouts/admin-layout';
import type { Role } from '@/types/role';
import { router, useForm } from '@inertiajs/react';

type CreateStaffProps = {
    roles: Pick<Role, 'id' | 'name'>[];
};

export default function CreateStaff({ roles }: CreateStaffProps) {
    const form = useForm({
        first_name: '',
        last_name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role_id: '',
    });

    const roleOptions = roles.map((role) => ({
        label: role.name,
        value: String(role.id),
    }));

    const hasAssignableRoles = roles.length > 0;

    return (
        <AdminLayout
            title="Add a new staff member"
            subtitle="Create a staff account and assign its role."
        >
            <Card className="w-full max-w-3xl gap-0 overflow-hidden rounded-lg border-storefront-border bg-storefront-surface py-0 shadow-none">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (form.processing || !hasAssignableRoles) {
                            return;
                        }

                        form.post('/admin/staff', {
                            onSuccess: () => {
                                toast.add({
                                    title: 'Staff member created',
                                    type: 'success',
                                });
                            },

                            onFinish: () => {
                                form.reset('password', 'password_confirmation');
                            },
                        });
                    }}
                >
                    <CardHeader className="px-5 py-5 sm:px-6">
                        <h2 className="text-lg font-semibold text-storefront-ink">
                            Account details
                        </h2>

                        <p className="text-sm text-storefront-muted">
                            Enter the staff member’s contact details and choose
                            a role.
                        </p>
                    </CardHeader>

                    <CardContent className="px-5 pb-6 sm:px-6">
                        <FieldGroup className="grid gap-5 sm:grid-cols-2">
                            <Field data-invalid={!!form.errors.first_name}>
                                <FieldLabel htmlFor="first-name">
                                    First name
                                </FieldLabel>

                                <Input
                                    id="first-name"
                                    name="first_name"
                                    value={form.data.first_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'first_name',
                                            event.target.value,
                                        )
                                    }
                                    autoComplete="given-name"
                                    required
                                    maxLength={100}
                                    readOnly={form.processing}
                                    aria-invalid={!!form.errors.first_name}
                                    aria-describedby={
                                        form.errors.first_name
                                            ? 'first-name-error'
                                            : undefined
                                    }
                                    className="h-10 border-storefront-border bg-storefront-surface shadow-none"
                                />

                                {form.errors.first_name && (
                                    <FieldError id="first-name-error">
                                        {form.errors.first_name}
                                    </FieldError>
                                )}
                            </Field>

                            <Field data-invalid={!!form.errors.last_name}>
                                <FieldLabel htmlFor="last-name">
                                    Last name
                                </FieldLabel>

                                <Input
                                    id="last-name"
                                    name="last_name"
                                    value={form.data.last_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'last_name',
                                            event.target.value,
                                        )
                                    }
                                    autoComplete="family-name"
                                    required
                                    maxLength={100}
                                    readOnly={form.processing}
                                    aria-invalid={!!form.errors.last_name}
                                    aria-describedby={
                                        form.errors.last_name
                                            ? 'last-name-error'
                                            : undefined
                                    }
                                    className="h-10 border-storefront-border bg-storefront-surface shadow-none"
                                />

                                {form.errors.last_name && (
                                    <FieldError id="last-name-error">
                                        {form.errors.last_name}
                                    </FieldError>
                                )}
                            </Field>

                            <Field
                                data-invalid={!!form.errors.email}
                                className="sm:col-span-2"
                            >
                                <FieldLabel htmlFor="email">
                                    Email address
                                </FieldLabel>

                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    value={form.data.email}
                                    onChange={(event) =>
                                        form.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                    autoComplete="email"
                                    required
                                    maxLength={255}
                                    readOnly={form.processing}
                                    aria-invalid={!!form.errors.email}
                                    aria-describedby={
                                        form.errors.email
                                            ? 'email-error'
                                            : undefined
                                    }
                                    className="h-10 border-storefront-border bg-storefront-surface shadow-none"
                                />

                                {form.errors.email && (
                                    <FieldError id="email-error">
                                        {form.errors.email}
                                    </FieldError>
                                )}
                            </Field>

                            <Field
                                data-invalid={!!form.errors.password}
                                className="sm:col-span-2"
                            >
                                <FieldLabel htmlFor="password">
                                    Password
                                </FieldLabel>

                                <Input
                                    id="password"
                                    name="password"
                                    type="password"
                                    autoComplete="new-password"
                                    readOnly={form.processing}
                                    aria-invalid={!!form.errors.password}
                                    value={form.data.password}
                                    onChange={(e) =>
                                        form.setData('password', e.target.value)
                                    }
                                    required
                                    className="h-10 border-storefront-border bg-storefront-surface shadow-none"
                                />

                                {form.errors.password && (
                                    <FieldError className="m-0 p-0">
                                        {form.errors.password}
                                    </FieldError>
                                )}
                            </Field>

                            <Field
                                data-invalid={
                                    !!form.errors.password_confirmation
                                }
                                className="sm:col-span-2"
                            >
                                <FieldLabel htmlFor="password_confirmation">
                                    Confirm Password
                                </FieldLabel>
                                <Input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    autoComplete="new-password"
                                    readOnly={form.processing}
                                    aria-invalid={
                                        !!form.errors.password_confirmation
                                    }
                                    value={form.data.password_confirmation}
                                    onChange={(e) =>
                                        form.setData(
                                            'password_confirmation',
                                            e.target.value,
                                        )
                                    }
                                    required
                                    className="h-10 border-storefront-border bg-storefront-surface shadow-none"
                                />

                                {form.errors.password_confirmation && (
                                    <FieldError>
                                        {form.errors.password_confirmation}
                                    </FieldError>
                                )}
                            </Field>

                            <Field
                                data-invalid={!!form.errors.role_id}
                                className="sm:col-span-2"
                            >
                                <FieldLabel htmlFor="role">Role</FieldLabel>

                                <Select
                                    name="role_id"
                                    items={roleOptions}
                                    value={form.data.role_id || null}
                                    onValueChange={(value) =>
                                        form.setData('role_id', value ?? '')
                                    }
                                    required
                                    disabled={
                                        form.processing || !hasAssignableRoles
                                    }
                                >
                                    <SelectTrigger
                                        id="role"
                                        aria-invalid={!!form.errors.role_id}
                                        aria-describedby={
                                            form.errors.role_id
                                                ? 'role-description role-error'
                                                : 'role-description'
                                        }
                                        className="h-10 w-full border-storefront-border bg-storefront-surface shadow-none"
                                    >
                                        <SelectValue placeholder="Select a role" />
                                    </SelectTrigger>

                                    <SelectContent alignItemWithTrigger={false}>
                                        <SelectGroup>
                                            {roleOptions.map(
                                                ({ label, value }) => (
                                                    <SelectItem
                                                        key={value}
                                                        value={value}
                                                    >
                                                        {label}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>

                                <p
                                    id="role-description"
                                    className="text-xs leading-5 text-storefront-muted"
                                >
                                    {hasAssignableRoles
                                        ? 'Staff inherit permissions from their assigned role.'
                                        : 'No roles are available for you to assign.'}
                                </p>

                                {form.errors.role_id && (
                                    <FieldError id="role-error">
                                        {form.errors.role_id}
                                    </FieldError>
                                )}
                            </Field>
                        </FieldGroup>
                    </CardContent>

                    <CardFooter className="flex justify-end border-t border-storefront-border px-5 py-5 sm:px-6">
                        <div className="flex items-center gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={() => router.visit('/admin/staff')}
                                className="cursor-pointer"
                            >
                                Cancel
                            </Button>

                            <Button
                                type="submit"
                                disabled={
                                    form.processing || !hasAssignableRoles
                                }
                                className="cursor-pointer bg-storefront-brand text-storefront-canvas hover:bg-storefront-brand hover:opacity-90"
                            >
                                {form.processing
                                    ? 'Creating staff member...'
                                    : 'Create staff member'}
                            </Button>
                        </div>
                    </CardFooter>
                </form>
            </Card>
        </AdminLayout>
    );
}
