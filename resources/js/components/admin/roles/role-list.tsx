import { Card, CardContent, CardHeader } from '@/components/ui/card';
import type { Role } from '@/types/role';
import { Info, Shield } from 'lucide-react';

type RoleListProps = {
    roles: Role[];
    selectedRoleId: number;
    onSelectRole: (id: number) => void;
};

export default function RoleList({
    roles,
    selectedRoleId,
    onSelectRole,
}: RoleListProps) {
    return (
        <Card className="min-w-0 gap-0 overflow-hidden rounded-lg border-storefront-border bg-storefront-surface py-0 shadow-none">
            <CardHeader className="border-b border-storefront-border px-5 py-4">
                <h2 className="text-xl font-bold text-storefront-ink">Roles</h2>
            </CardHeader>

            <CardContent className="p-0">
                <ul className="divide-y divide-storefront-border">
                    {roles.map((role) => {
                        const isSelected = selectedRoleId === role.id;

                        return (
                            <li key={role.id}>
                                <button
                                    type="button"
                                    onClick={() => onSelectRole(role.id)}
                                    aria-pressed={isSelected}
                                    className={`flex w-full cursor-pointer items-center gap-3 border-l-3 py-4 pr-4 pl-4 text-left transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-storefront-brand ${
                                        isSelected
                                            ? 'border-storefront-brand bg-storefront-brand/10'
                                            : 'border-transparent hover:bg-storefront-brand/5'
                                    }`}
                                >
                                    <Shield
                                        aria-hidden="true"
                                        strokeWidth={1.5}
                                        className={`size-5 shrink-0 ${
                                            isSelected
                                                ? 'text-storefront-brand'
                                                : 'text-storefront-ink'
                                        }`}
                                    />

                                    <div className="min-w-0 flex-1">
                                        <p className="text-sm leading-5 font-semibold wrap-break-word text-storefront-ink">
                                            {role.name}
                                        </p>

                                        {role.description && (
                                            <p className="mt-0.5 line-clamp-2 text-xs leading-5 text-storefront-muted">
                                                {role.description}
                                            </p>
                                        )}
                                    </div>

                                    <span className="shrink-0 rounded-full bg-storefront-brand/5 px-2 py-0.5 text-xs font-medium whitespace-nowrap text-storefront-ink tabular-nums">
                                        {role.staff_count}{' '}
                                        {role.staff_count === 1
                                            ? 'member'
                                            : 'members'}
                                    </span>
                                </button>
                            </li>
                        );
                    })}
                </ul>
            </CardContent>

            <div className="mx-5 mt-2 flex items-start gap-2 border-t border-storefront-border py-4">
                <Info
                    aria-hidden="true"
                    className="mt-0.5 size-4 shrink-0 text-storefront-muted"
                />
                <p className="text-xs leading-5 text-storefront-muted">
                    Assign roles when creating staff accounts.
                </p>
            </div>
        </Card>
    );
}
