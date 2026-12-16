import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import Error from '@/components/ui/error';
import { toast } from '@/components/ui/toast';
import type { Role } from '@/types/role';
import { useForm } from '@inertiajs/react';

type DeleteRoleDialogProps = {
    role: Role;
    onClose: () => void;
};

export default function DeleteRoleDialog({
    role,
    onClose,
}: DeleteRoleDialogProps) {
    const form = useForm<{ role?: string }>({});

    return (
        <Dialog
            open={true}
            onOpenChange={(isOpen) => {
                if (!isOpen && !form.processing) {
                    onClose();
                }
            }}
        >
            <DialogContent className="sm:max-w-sm">
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (form.processing) {
                            return;
                        }

                        form.delete(`/admin/roles/${role.id}`, {
                            onSuccess: () => {
                                onClose();

                                toast.add({
                                    title: 'Role deleted',
                                    type: 'success',
                                });
                            },
                        });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>Delete role</DialogTitle>
                        <DialogDescription>
                            Are you sure you want to delete "
                            <span className="font-bold">{role.name}</span>"?
                            This action cannot be undone.
                        </DialogDescription>
                    </DialogHeader>

                    {form.errors.role && <Error message={form.errors.role} />}

                    <DialogFooter>
                        <DialogClose
                            render={
                                <Button
                                    variant="outline"
                                    type="button"
                                    className="hover:cursor-pointer"
                                    disabled={form.processing}
                                >
                                    Cancel
                                </Button>
                            }
                        />
                        <Button
                            type="submit"
                            variant="destructive"
                            className="cursor-pointer"
                            disabled={form.processing}
                        >
                            {form.processing ? 'Deleting...' : 'Delete'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
