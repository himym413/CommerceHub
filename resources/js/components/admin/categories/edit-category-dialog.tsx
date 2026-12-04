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
import {
    Field,
    FieldDescription,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { toast } from '@/components/ui/toast';
import { useForm } from '@inertiajs/react';

type EditCategoryDialogProps = {
    category: {
        id: number;
        name: string;
        image_path: string | null;
    };
    onClose: () => void;
};

export function EditCategoryDialog({
    category,
    onClose,
}: EditCategoryDialogProps) {
    const form = useForm({
        _method: 'patch',
        name: category.name,
        image: null as File | null,
    });

    return (
        <Dialog
            open={true}
            onOpenChange={(isOpen) => {
                if (!isOpen) {
                    onClose();
                }
            }}
        >
            <DialogContent className="sm:max-w-sm">
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(`/admin/categories/${category.id}`, {
                            onSuccess: () => {
                                onClose();

                                toast.add({
                                    title: 'Category updated',
                                    type: 'success',
                                });
                            },
                        });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>Edit category</DialogTitle>
                        <DialogDescription>
                            Update the category name and picture.
                        </DialogDescription>
                    </DialogHeader>
                    <FieldGroup>
                        <Field>
                            <FieldLabel htmlFor="category_name">
                                Name
                            </FieldLabel>
                            <Input
                                id="category_name"
                                name="name"
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                required
                                maxLength={100}
                            />
                            {form.errors.name && (
                                <Error message={form.errors.name} />
                            )}
                        </Field>

                        <Field className="w-full">
                            <FieldLabel htmlFor="edit-category-image">
                                Picture
                            </FieldLabel>
                            <div className="flex items-center gap-3">
                                {category.image_path && (
                                    <img
                                        src={`/storage/${category.image_path}`}
                                        alt=""
                                        className="block w-10 rounded-sm"
                                    />
                                )}
                                <Input
                                    id="edit-category-image"
                                    name="image"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={(event) =>
                                        form.setData(
                                            'image',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            </div>
                            {!category.image_path && (
                                <p>This category has no image.</p>
                            )}
                            <FieldDescription>
                                Optional.{' '}
                                {category.image_path && (
                                    <span className="font-bold">
                                        Leave empty to keep the current image.
                                    </span>
                                )}{' '}
                                JPG, PNG, or WebP, up to 2MB.
                            </FieldDescription>

                            {form.errors.image && (
                                <Error message={form.errors.image} />
                            )}
                        </Field>
                    </FieldGroup>
                    <DialogFooter>
                        <DialogClose
                            render={
                                <Button
                                    variant="outline"
                                    type="button"
                                    className="hover:cursor-pointer"
                                >
                                    Cancel
                                </Button>
                            }
                        />
                        <Button
                            type="submit"
                            className="bg-storefront-brand hover:cursor-pointer hover:bg-storefront-brand hover:opacity-90"
                            disabled={form.processing}
                        >
                            Save changes
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
