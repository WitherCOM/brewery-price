import { Form, Head } from '@inertiajs/react';

export default function Login() {
    return (
        <>
            <Head title="Log in" />
            <div className="flex min-h-screen items-center justify-center px-4">
                <div className="w-full max-w-sm rounded-lg bg-white p-8 shadow">
                    <h1 className="mb-6 text-2xl font-semibold text-gray-900">Log in</h1>

                    <Form action="/login" method="post" resetOnSuccess={['password']} className="space-y-4">
                        {({ errors, processing }) => (
                            <>
                                <div>
                                    <label htmlFor="email" className="mb-1 block text-sm font-medium text-gray-700">
                                        Email
                                    </label>
                                    <input
                                        id="email"
                                        type="email"
                                        name="email"
                                        autoComplete="email"
                                        autoFocus
                                        required
                                        className="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500"
                                    />
                                    {errors.email && <p className="mt-1 text-sm text-red-600">{errors.email}</p>}
                                </div>

                                <div>
                                    <label htmlFor="password" className="mb-1 block text-sm font-medium text-gray-700">
                                        Password
                                    </label>
                                    <input
                                        id="password"
                                        type="password"
                                        name="password"
                                        autoComplete="current-password"
                                        required
                                        className="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500"
                                    />
                                    {errors.password && <p className="mt-1 text-sm text-red-600">{errors.password}</p>}
                                </div>

                                <label className="flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="remember" value="1" className="rounded border-gray-300" />
                                    Remember me
                                </label>

                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full rounded-md bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50"
                                >
                                    {processing ? 'Logging in…' : 'Log in'}
                                </button>
                            </>
                        )}
                    </Form>
                </div>
            </div>
        </>
    );
}
