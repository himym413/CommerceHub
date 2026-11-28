import ProductForm from '@/components/admin/products/product-form';
import AdminLayout from '@/layouts/admin-layout';
import { CategoryOption } from '@/types/product';

type CreateProductProps = {
    categories: CategoryOption[];
};

export default function CreateProduct({ categories }: CreateProductProps) {
    return (
        <AdminLayout
            title="Add product"
            subtitle="Create a product for your catalog."
        >
            <ProductForm categories={categories} />
        </AdminLayout>
    );
}
