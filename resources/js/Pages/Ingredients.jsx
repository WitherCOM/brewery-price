import { Form, Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../Components/AppLayout';

const inputClass =
    'w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500';

function IngredientRow({ ingredient }) {
    const [adding, setAdding] = useState(false);

    return (
        <>
            <tr>
                <td className="py-2 text-gray-900">{ingredient.name}</td>
                <td className="py-2 text-right text-gray-700">{ingredient.quantity}</td>
                <td className="py-2 text-right text-gray-700">{ingredient.unitPrice}</td>
                <td className="py-2 pl-4 text-gray-500">{ingredient.unit}</td>
                <td className="py-2 pl-4 text-right">
                    <div className="flex justify-end gap-3">
                        {!adding && (
                            <button
                                type="button"
                                onClick={() => setAdding(true)}
                                className="text-amber-700 hover:underline"
                            >
                                Add stock
                            </button>
                        )}
                        {ingredient.historyCount > 0 && (
                            <Form action={`/ingredients/${ingredient.id}/undo`} method="post">
                                {({ processing }) => (
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="text-gray-600 hover:underline disabled:opacity-50"
                                    >
                                        Undo
                                    </button>
                                )}
                            </Form>
                        )}
                    </div>
                </td>
            </tr>
            {adding && (
                <tr>
                    <td colSpan={5} className="pb-3">
                        <Form
                            action={`/ingredients/${ingredient.id}/stock`}
                            method="post"
                            onSuccess={() => setAdding(false)}
                            className="flex flex-wrap items-start gap-3 rounded-md bg-gray-50 p-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <div>
                                        <label className="mb-1 block text-xs font-medium text-gray-700">
                                            Quantity
                                        </label>
                                        <input
                                            type="number"
                                            name="quantity"
                                            step="any"
                                            min="0"
                                            required
                                            autoFocus
                                            className={inputClass}
                                        />
                                        {errors.quantity && (
                                            <p className="mt-1 text-sm text-red-600">{errors.quantity}</p>
                                        )}
                                    </div>
                                    <div>
                                        <label className="mb-1 block text-xs font-medium text-gray-700">
                                            Unit price
                                        </label>
                                        <input
                                            type="number"
                                            name="unit_price"
                                            step="any"
                                            min="0"
                                            required
                                            className={inputClass}
                                        />
                                        {errors.unit_price && (
                                            <p className="mt-1 text-sm text-red-600">{errors.unit_price}</p>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-2 self-end">
                                        <button
                                            type="submit"
                                            disabled={processing}
                                            className="rounded-md bg-amber-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50"
                                        >
                                            Add
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setAdding(false)}
                                            className="px-2 py-1.5 text-sm text-gray-600"
                                        >
                                            Cancel
                                        </button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </td>
                </tr>
            )}
        </>
    );
}

export default function Ingredients({ ingredients }) {
    const { flash } = usePage().props;

    return (
        <AppLayout breadcrumbs={[{ label: 'Dashboard', href: '/' }, { label: 'Ingredients' }]}>
            <Head title="Ingredients" />
            <div className="mx-auto max-w-3xl px-4 py-10">
                <h1 className="mb-6 text-2xl font-semibold text-gray-900">Ingredients</h1>

                {flash?.success && (
                    <p className="mb-4 rounded-md bg-green-50 px-4 py-2 text-sm text-green-800">{flash.success}</p>
                )}
                {flash?.error && (
                    <p className="mb-4 rounded-md bg-red-50 px-4 py-2 text-sm text-red-800">{flash.error}</p>
                )}

                <div className="rounded-lg bg-white p-6 shadow">
                    {ingredients.length === 0 ? (
                        <p className="text-sm text-gray-500">No ingredients yet.</p>
                    ) : (
                        <table className="w-full text-left text-sm">
                            <thead className="text-gray-500">
                                <tr>
                                    <th className="pb-2 font-medium">Name</th>
                                    <th className="pb-2 text-right font-medium">Quantity</th>
                                    <th className="pb-2 text-right font-medium">Unit price</th>
                                    <th className="pb-2 pl-4 font-medium">Unit</th>
                                    <th className="pb-2" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {ingredients.map((ingredient) => (
                                    <IngredientRow key={ingredient.id} ingredient={ingredient} />
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
