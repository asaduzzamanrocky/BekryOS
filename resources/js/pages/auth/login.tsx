import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    useRememberedWorkspace,
    WorkspacePicker,
} from '@/components/workspace-picker';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { login as passkeyLogin, loginOptions } from '@/routes/passkey';
import { request } from '@/routes/password';
import type { WorkspaceOption } from '@/types';
import { t } from '@/lib/i18n';

type Props = {
    status?: string;
    canResetPassword: boolean;
    workspaces: WorkspaceOption[];
};

export default function Login({ status, canResetPassword, workspaces }: Props) {
    const [workspace, setWorkspace] = useRememberedWorkspace(workspaces);

    return (
        <>
            <Head title={t('Sign in')} />

            {status && (
                <p
                    role="status"
                    className="rounded-lg bg-muted px-4 py-3 text-sm font-medium"
                >
                    {status}
                </p>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                resetOnError={['password']}
                className="space-y-5"
            >
                {({ processing, errors }) => (
                    <>
                        <WorkspacePicker
                            options={workspaces}
                            value={workspace}
                            onChange={setWorkspace}
                            error={errors.workspace}
                        />

                        <div className="grid gap-2">
                            <Label htmlFor="email">{t('Email address')}</Label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                required
                                autoFocus
                                autoComplete="email"
                                aria-invalid={Boolean(errors.email)}
                                aria-describedby={
                                    errors.email ? 'email-error' : undefined
                                }
                            />
                            <InputError
                                id="email-error"
                                message={errors.email}
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">{t('Password')}</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                autoComplete="current-password"
                                aria-invalid={Boolean(errors.password)}
                                aria-describedby={
                                    errors.password
                                        ? 'password-error'
                                        : undefined
                                }
                            />
                            <InputError
                                id="password-error"
                                message={errors.password}
                            />
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-x-4">
                            <Label
                                htmlFor="remember"
                                className="flex min-h-11 cursor-pointer items-center gap-3"
                            >
                                <Checkbox id="remember" name="remember" />
                                {t('Remember me')}
                            </Label>
                            {canResetPassword && (
                                <TextLink
                                    href={request()}
                                    className="inline-flex min-h-11 items-center text-sm"
                                >
                                    {t('Forgot your password?')}
                                </TextLink>
                            )}
                        </div>

                        <Button
                            type="submit"
                            size="lg"
                            className="w-full"
                            disabled={processing}
                            data-test="login-button"
                        >
                            {processing && <Spinner />}
                            {processing ? t('Signing in...') : t('Sign in')}
                        </Button>
                    </>
                )}
            </Form>

            <PasskeyVerify
                routes={{
                    options: loginOptions(),
                    submit: passkeyLogin({ query: { workspace } }),
                }}
                separator={t('Or')}
                separatorPosition="before"
            />

            <p className="text-center text-sm text-muted-foreground">
                {t('Don’t have an account?')}{' '}
                <TextLink href={register()}>{t('Sign up')}</TextLink>
            </p>
        </>
    );
}

Login.layout = {
    title: 'Welcome back',
    description: 'Choose where you are working, then sign in.',
};
