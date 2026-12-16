import Error from '@/components/ui/error';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { RolePermission } from '@/types/role';

type RolePermissionsProps = {
    permissions: Pick<RolePermission, 'name' | 'label'>[];
    values: Pick<RolePermission, 'name' | 'access_level'>[];
    errors: Partial<Record<string, string>>;
    readOnly: boolean;
    onChange: (
        name: string,
        accessLevel: RolePermission['access_level'],
    ) => void;
};

const accessLevels = [
    {
        label: 'None',
        value: 0,
    },
    {
        label: 'View',
        value: 1,
    },
    {
        label: 'Edit',
        value: 2,
    },
] as const;

export default function RolePermissions({
    permissions,
    values,
    errors,
    readOnly,
    onChange,
}: RolePermissionsProps) {
    return (
        <section
            aria-labelledby="role-permissions-heading"
            className="border-t border-storefront-border pt-5"
        >
            <h3
                id="role-permissions-heading"
                className="text-lg font-semibold text-storefront-ink"
            >
                Permissions
            </h3>

            <p className="mt-1 text-sm text-storefront-muted">
                Choose the access level for each area.
            </p>

            <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs leading-5 text-storefront-muted">
                <p>
                    <span className="font-medium text-storefront-ink">
                        None:
                    </span>{' '}
                    no access
                </p>

                <p>
                    <span className="font-medium text-storefront-ink">
                        View:
                    </span>{' '}
                    read only
                </p>

                <p>
                    <span className="font-medium text-storefront-ink">
                        Edit:
                    </span>{' '}
                    create, update and delete
                </p>
            </div>

            <div className="mt-4 overflow-hidden rounded-lg border border-storefront-border">
                {errors.permissions && <Error message={errors.permissions} />}

                <Table aria-labelledby="role-permissions-heading">
                    <TableHeader>
                        <TableRow className="border-storefront-border bg-storefront-brand/5 hover:bg-storefront-brand/5">
                            <TableHead className="px-4 py-3 text-xs font-semibold text-storefront-ink">
                                Permission
                            </TableHead>

                            <TableHead className="w-36 px-4 py-3 text-xs font-semibold text-storefront-ink sm:w-44">
                                Access level
                            </TableHead>
                        </TableRow>
                    </TableHeader>

                    <TableBody>
                        {permissions.map((permission, index) => {
                            const currentLevel =
                                values.find(
                                    (item) => item.name === permission.name,
                                )?.access_level ?? 0;

                            const permissionError =
                                errors[`permissions.${index}.access_level`];

                            return (
                                <TableRow
                                    key={permission.name}
                                    className="border-storefront-border hover:bg-storefront-brand/5"
                                >
                                    <TableCell className="px-4 py-3.5 text-sm font-medium wrap-break-word whitespace-normal text-storefront-ink">
                                        {permission.label}
                                    </TableCell>

                                    <TableCell className="px-4 py-3.5">
                                        <RadioGroup
                                            name={`permission-${permission.name}`}
                                            aria-label={`Access level for ${permission.label}`}
                                            value={currentLevel}
                                            readOnly={readOnly}
                                            onValueChange={(value) => {
                                                if (
                                                    value !== 0 &&
                                                    value !== 1 &&
                                                    value !== 2
                                                ) {
                                                    return;
                                                }

                                                onChange(
                                                    permission.name,
                                                    value,
                                                );
                                            }}
                                            className="inline-flex items-center gap-0 overflow-hidden rounded-md border border-storefront-border"
                                        >
                                            {accessLevels.map((accessLevel) => (
                                                <Label
                                                    key={accessLevel.value}
                                                    className={`flex min-w-16 items-center justify-center gap-2 px-3 py-2 text-xs font-medium ${
                                                        currentLevel ===
                                                        accessLevel.value
                                                            ? 'bg-storefront-brand text-storefront-surface'
                                                            : `bg-storefront-surface text-storefront-muted ${
                                                                  !readOnly
                                                                      ? 'hover:bg-storefront-brand/5'
                                                                      : ''
                                                              }`
                                                    } ${!readOnly ? 'cursor-pointer' : ''}`}
                                                >
                                                    <RadioGroupItem
                                                        value={
                                                            accessLevel.value
                                                        }
                                                    />
                                                    {accessLevel.label}
                                                </Label>
                                            ))}
                                        </RadioGroup>

                                        {permissionError && (
                                            <div className="mt-2">
                                                <Error
                                                    message={permissionError}
                                                />
                                            </div>
                                        )}
                                    </TableCell>
                                </TableRow>
                            );
                        })}
                    </TableBody>
                </Table>
            </div>
        </section>
    );
}
