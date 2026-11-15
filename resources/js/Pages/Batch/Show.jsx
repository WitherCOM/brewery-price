import { Form, Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Components/AppLayout';
import BottleIcon from '../../Components/BottleIcon';

const typeTitles = {
    fermentables: 'Fermentables',
    hops: 'Hops',
    miscs: 'Miscs',
    yeasts: 'Yeasts',
};

const inputClass =
    'w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500';
const buttonClass =
    'rounded-md bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50';

function FieldError({ message }) {
    return message ? <p className="mt-1 text-sm text-red-600">{message}</p> : null;
}

function RecipeEditor({ batch, batchIngredient, recipeItems, onDone }) {
    const { errors } = usePage().props;
    const [refs, setRefs] = useState(batchIngredient.refs);
    const [billedQuantity, setBilledQuantity] = useState(batchIngredient.billedQuantity);
    const [processing, setProcessing] = useState(false);

    const editable = recipeItems.filter((item) => item.id && (!item.assignedTo || refs.includes(item.id)));

    const toggle = (id) =>
        setRefs((current) => (current.includes(id) ? current.filter((ref) => ref !== id) : [...current, id]));

    const save = () =>
        router.patch(
            `/batches/${batch.id}/ingredients/${batchIngredient.id}`,
            { refs, billed_quantity: billedQuantity },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: onDone,
            },
        );

    return (
        <div className="mt-3 space-y-3 rounded-md bg-gray-50 p-4">
            <div>
                <label className="mb-1 block text-sm font-medium text-gray-700">Billed quantity</label>
                <input
                    type="number"
                    step="any"
                    value={billedQuantity}
                    onChange={(event) => setBilledQuantity(event.target.value)}
                    className={inputClass}
                />
                <FieldError message={errors.billed_quantity} />
            </div>
            <div>
                <p className="mb-1 text-sm font-medium text-gray-700">Recipe items</p>
                {editable.map((item) => (
                    <label key={item.id} className="flex items-center gap-2 py-1 text-sm text-gray-900">
                        <input
                            type="checkbox"
                            checked={refs.includes(item.id)}
                            onChange={() => toggle(item.id)}
                            className="size-4 accent-amber-600"
                        />
                        {item.name}
                        <span className="ml-auto text-gray-500">{item.quantity}</span>
                    </label>
                ))}
                <FieldError message={errors.refs} />
            </div>
            <div className="flex gap-2">
                <button type="button" onClick={save} disabled={processing} className={buttonClass}>
                    Save
                </button>
                <button type="button" onClick={onDone} className="px-3 py-2 text-sm text-gray-600">
                    Cancel
                </button>
            </div>
        </div>
    );
}

function BatchIngredientRow({ batch, batchIngredient, recipeItems }) {
    const [editing, setEditing] = useState(false);
    const refItems = recipeItems.filter((item) => batchIngredient.refs.includes(item.id));

    const remove = () => {
        if (window.confirm(`Remove ${batchIngredient.name} from this batch?`)) {
            router.delete(`/batches/${batch.id}/ingredients/${batchIngredient.id}`, { preserveScroll: true });
        }
    };

    return (
        <li className="py-3 text-sm">
            <div className="flex items-baseline gap-3">
                <span className="font-medium text-gray-900">{batchIngredient.name}</span>
                <span className="text-gray-500">{batchIngredient.unit}</span>
                <span className="ml-auto text-gray-700">
                    {batchIngredient.billedQuantity} × {batchIngredient.billedUnitPrice}
                </span>
                {batchIngredient.isRecipe && !editing && (
                    <button
                        type="button"
                        onClick={() => setEditing(true)}
                        className="text-amber-700 hover:underline"
                    >
                        Edit
                    </button>
                )}
                <button type="button" onClick={remove} className="text-red-600 hover:underline">
                    Remove
                </button>
            </div>
            {batchIngredient.isRecipe && (
                <p className="mt-1 text-gray-500">{refItems.map((item) => item.name).join(', ')}</p>
            )}
            {editing && (
                <RecipeEditor
                    batch={batch}
                    batchIngredient={batchIngredient}
                    recipeItems={recipeItems}
                    onDone={() => setEditing(false)}
                />
            )}
        </li>
    );
}

function BrewfatherMatch({ batch, recipeItems, ingredients, units }) {
    const { errors } = usePage().props;
    const [selected, setSelected] = useState([]);
    const [search, setSearch] = useState('');
    const [ingredientId, setIngredientId] = useState(null);
    const [billedQuantity, setBilledQuantity] = useState('');
    const [newName, setNewName] = useState(null);
    const [newUnit, setNewUnit] = useState('');
    const [newPrice, setNewPrice] = useState('');
    const [processing, setProcessing] = useState(false);

    const selectedItems = recipeItems.filter((item) => selected.includes(item.id));
    const isRecipe = selectedItems.length > 1;
    const singleQuantity = selectedItems.length === 1 ? selectedItems[0].quantity : null;

    const term = search.trim().toLowerCase();
    const selectedNames = selectedItems.map((item) => item.name.toLowerCase());
    const candidates = ingredients.filter((ingredient) => {
        const name = ingredient.name.toLowerCase();

        return term ? name.includes(term) : selectedNames.some((selectedName) => name.includes(selectedName));
    });

    const toggle = (id) =>
        setSelected((current) => (current.includes(id) ? current.filter((ref) => ref !== id) : [...current, id]));

    const canCreate = (selected.length > 0 || term) && candidates.length === 0;
    const defaultName = isRecipe ? (batch.recipeName ?? '') : (selectedItems[0]?.name ?? '');
    const effectiveName = newName ?? defaultName;
    const effectiveUnit = isRecipe ? 'RECIPE_PACK' : newUnit;

    const reset = () => {
        setSelected([]);
        setSearch('');
        setIngredientId(null);
        setBilledQuantity('');
        setNewName(null);
        setNewUnit('');
        setNewPrice('');
    };

    const submit = (ingredientData) =>
        router.post(
            `/batches/${batch.id}/ingredients`,
            {
                ...ingredientData,
                refs: selected,
                billed_quantity: isRecipe ? billedQuantity : singleQuantity,
            },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: reset,
            },
        );

    const add = () => submit({ ingredient_id: ingredientId });

    const createAndAdd = () =>
        submit({ new_ingredient: { name: effectiveName, unit: effectiveUnit, unit_price: newPrice } });

    const groups = Object.keys(typeTitles)
        .map((type) => ({ type, items: recipeItems.filter((item) => item.type === type) }))
        .filter((group) => group.items.length > 0);

    return (
        <div className="grid gap-6 md:grid-cols-2">
            <div>
                <h3 className="mb-2 text-sm font-semibold text-gray-700">Brewfather recipe</h3>
                {groups.length === 0 && <p className="text-sm text-gray-500">This batch has no recipe items.</p>}
                {groups.map((group) => (
                    <div key={group.type} className="mb-3">
                        <p className="text-xs font-medium uppercase text-gray-400">{typeTitles[group.type]}</p>
                        {group.items.map((item) => {
                            const disabled = !item.id || !!item.assignedTo;

                            return (
                                <label
                                    key={item.id ?? item.name}
                                    className={`flex items-center gap-2 py-1 text-sm ${
                                        disabled ? 'cursor-not-allowed text-gray-400' : 'cursor-pointer text-gray-900'
                                    }`}
                                >
                                    <input
                                        type="checkbox"
                                        disabled={disabled}
                                        checked={selected.includes(item.id)}
                                        onChange={() => toggle(item.id)}
                                        className="size-4 accent-amber-600"
                                    />
                                    <span className={item.assignedTo ? 'line-through' : ''}>{item.name}</span>
                                    {item.assignedTo && <span className="text-xs">→ {item.assignedTo}</span>}
                                    <span className="ml-auto">{item.quantity}</span>
                                </label>
                            );
                        })}
                    </div>
                ))}
            </div>

            <div>
                <h3 className="mb-2 text-sm font-semibold text-gray-700">Ingredient</h3>
                <input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder="Search ingredients…"
                    className={`${inputClass} mb-2`}
                />

                {selected.length === 0 && !term && (
                    <p className="text-sm text-gray-500">Check recipe items to see matching ingredients.</p>
                )}
                {canCreate && <p className="text-sm text-gray-500">No matching ingredient. Create a new one:</p>}

                <ul>
                    {candidates.map((ingredient) => (
                        <li key={ingredient.id}>
                            <label className="flex cursor-pointer items-center gap-2 py-1 text-sm text-gray-900">
                                <input
                                    type="radio"
                                    name="ingredient"
                                    checked={ingredientId === ingredient.id}
                                    onChange={() => setIngredientId(ingredient.id)}
                                    className="accent-amber-600"
                                />
                                {ingredient.name}
                                <span className="text-xs text-gray-500">{ingredient.unit}</span>
                                <span className="ml-auto text-gray-500">{ingredient.unitPrice}</span>
                            </label>
                        </li>
                    ))}
                </ul>
                <FieldError message={errors.ingredient_id} />

                {canCreate && selected.length > 0 && (
                    <div className="mt-2 space-y-2 rounded-md bg-gray-50 p-3">
                        <div>
                            <label className="mb-1 block text-sm font-medium text-gray-700">Name</label>
                            <input
                                value={effectiveName}
                                onChange={(event) => setNewName(event.target.value)}
                                className={inputClass}
                            />
                            <FieldError message={errors['new_ingredient.name']} />
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium text-gray-700">Unit</label>
                            <select
                                value={effectiveUnit}
                                onChange={(event) => setNewUnit(event.target.value)}
                                disabled={isRecipe}
                                className={inputClass}
                            >
                                <option value="">Select a unit…</option>
                                {units
                                    .filter((unit) => !isRecipe || unit === 'RECIPE_PACK')
                                    .map((unit) => (
                                        <option key={unit} value={unit}>
                                            {unit}
                                        </option>
                                    ))}
                            </select>
                            <FieldError message={errors['new_ingredient.unit']} />
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium text-gray-700">Unit price</label>
                            <input
                                type="number"
                                step="any"
                                min="0"
                                value={newPrice}
                                onChange={(event) => setNewPrice(event.target.value)}
                                className={inputClass}
                            />
                            <FieldError message={errors['new_ingredient.unit_price']} />
                        </div>
                    </div>
                )}

                {isRecipe && (
                    <div className="mt-3">
                        <label className="mb-1 block text-sm font-medium text-gray-700">Billed quantity</label>
                        <input
                            type="number"
                            step="any"
                            value={billedQuantity}
                            onChange={(event) => setBilledQuantity(event.target.value)}
                            className={inputClass}
                        />
                        <FieldError message={errors.billed_quantity} />
                    </div>
                )}
                <FieldError message={errors.refs} />

                {canCreate && selected.length > 0 ? (
                    <button
                        type="button"
                        onClick={createAndAdd}
                        disabled={processing || !effectiveName || !effectiveUnit || newPrice === ''}
                        className={`${buttonClass} mt-3`}
                    >
                        {isRecipe ? 'Create and add as recipe' : 'Create and add to batch'}
                    </button>
                ) : (
                    <button
                        type="button"
                        onClick={add}
                        disabled={processing || !ingredientId || selected.length === 0}
                        className={`${buttonClass} mt-3`}
                    >
                        {isRecipe ? 'Add as recipe' : 'Add to batch'}
                    </button>
                )}
            </div>
        </div>
    );
}

function BottlingSection({ batch, bottles }) {
    const { errors } = usePage().props;

    return (
        <div className="mb-8 rounded-lg bg-white p-6 shadow">
            <h2 className="mb-4 text-lg font-medium text-gray-900">Bottling</h2>
            {bottles.length === 0 ? (
                <p className="text-sm text-gray-500">No bottles defined yet. Create some on the Bottles page.</p>
            ) : (
                <Form action={`/batches/${batch.id}/bottles`} method="put">
                    {({ processing }) => (
                        <>
                            <ul className="divide-y divide-gray-100">
                                {bottles.map((bottle) => (
                                    <li key={bottle.id} className="flex items-center justify-between gap-4 py-2 text-sm">
                                        <label htmlFor={`bottle-${bottle.id}`} className="flex items-center gap-2 text-gray-900">
                                            <BottleIcon name={bottle.icon} className="h-5 w-5 text-amber-700" />
                                            {bottle.name}
                                            <span className="text-gray-500">({bottle.volume} L)</span>
                                        </label>
                                        <span className="ml-auto w-24 text-right text-gray-700" title="Actual price per piece">
                                            {bottle.actualPrice === null ? '–' : bottle.actualPrice.toFixed(2)}
                                        </span>
                                        <div className="w-28">
                                            <input
                                                id={`bottle-${bottle.id}`}
                                                type="number"
                                                name={`bottles[${bottle.id}]`}
                                                min="0"
                                                step="1"
                                                defaultValue={bottle.filledQuantity ?? ''}
                                                className={inputClass}
                                            />
                                            <FieldError message={errors[`bottles.${bottle.id}`]} />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                            <button type="submit" disabled={processing} className={`${buttonClass} mt-4`}>
                                Save bottling
                            </button>
                        </>
                    )}
                </Form>
            )}
        </div>
    );
}

function TravelCostSection({ batch }) {
    const { errors } = usePage().props;

    return (
        <div className="mt-8 rounded-lg bg-white p-6 shadow">
            <h2 className="mb-4 text-lg font-medium text-gray-900">Travel cost</h2>
            <Form action={`/batches/${batch.id}/travel-cost`} method="patch" className="flex items-start gap-3">
                {({ processing }) => (
                    <>
                        <div className="w-40">
                            <input
                                type="number"
                                name="travel_cost"
                                aria-label="Travel cost"
                                min="0"
                                step="any"
                                defaultValue={batch.travelCost}
                                required
                                className={inputClass}
                            />
                            <FieldError message={errors.travel_cost} />
                        </div>
                        <button type="submit" disabled={processing} className={buttonClass}>
                            Save
                        </button>
                    </>
                )}
            </Form>
        </div>
    );
}

export default function BatchShow({ batch, batchIngredients, recipeItems, ingredients, units, bottles }) {
    const { flash } = usePage().props;

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Dashboard', href: '/' }, { label: 'Batches', href: '/batches' }, { label: batch.name }]}
        >
            <Head title={batch.name} />
            <div className="mx-auto max-w-4xl px-4 py-10">
                <h1 className="mb-6 text-2xl font-semibold text-gray-900">{batch.name}</h1>

                {flash?.success && (
                    <p className="mb-4 rounded-md bg-green-50 px-4 py-2 text-sm text-green-800">{flash.success}</p>
                )}

                <div className="mb-8 rounded-lg bg-white p-6 shadow">
                    <h2 className="mb-2 text-lg font-medium text-gray-900">Batch ingredients</h2>
                    {batchIngredients.length === 0 ? (
                        <p className="text-sm text-gray-500">No ingredients added yet.</p>
                    ) : (
                        <ul className="divide-y divide-gray-100">
                            {batchIngredients.map((batchIngredient) => (
                                <BatchIngredientRow
                                    key={batchIngredient.id}
                                    batch={batch}
                                    batchIngredient={batchIngredient}
                                    recipeItems={recipeItems}
                                />
                            ))}
                        </ul>
                    )}
                </div>

                <BottlingSection batch={batch} bottles={bottles} />

                <div className="rounded-lg bg-white p-6 shadow">
                    <h2 className="mb-4 text-lg font-medium text-gray-900">Brewfather match</h2>
                    <BrewfatherMatch batch={batch} recipeItems={recipeItems} ingredients={ingredients} units={units} />
                </div>

                <TravelCostSection batch={batch} />
            </div>
        </AppLayout>
    );
}
