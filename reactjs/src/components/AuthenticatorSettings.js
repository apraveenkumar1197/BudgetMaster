import React from "react";
import { Alert, Box, Button, Container, Paper, Stack, TextField, Typography } from "@mui/material";
import LoginAPI from "../repo/Login";

export function AuthenticatorSettings() {
    const [enabled, setEnabled] = React.useState(null);
    const [stage, setStage] = React.useState('idle');
    const [setup, setSetup] = React.useState(null);
    const [code, setCode] = React.useState('');
    const [busy, setBusy] = React.useState(false);
    const [error, setError] = React.useState('');
    const [message, setMessage] = React.useState('');

    React.useEffect(() => {
        LoginAPI.authenticatorStatus()
            .then(({ data }) => setEnabled(data.enabled))
            .catch(() => setError('Could not load Authenticator settings.'));
    }, []);

    async function run(action) {
        setBusy(true);
        setError('');
        setMessage('');
        try {
            await action();
        } catch (err) {
            const data = err.response?.data;
            setError(data?.errors?.code?.[0] ?? data?.message ?? 'Could not update Authenticator settings.');
        } finally {
            setBusy(false);
        }
    }

    function sendEmail() {
        return run(async () => {
            await LoginAPI.sendAuthenticatorSetupCode();
            setCode('');
            setSetup(null);
            setStage('email');
            setMessage('Check your email for the setup code.');
        });
    }

    function submit(event) {
        event.preventDefault();
        run(async () => {
            if (stage === 'email') {
                const { data } = await LoginAPI.startAuthenticatorSetup(code);
                setSetup(data);
                setStage('confirm');
            } else {
                await LoginAPI.confirmAuthenticatorSetup(code);
                setSetup(null);
                setStage('idle');
                setEnabled(true);
                setMessage('Authenticator is ready to use.');
            }
            setCode('');
        });
    }

    return (
        <Container maxWidth="sm">
            <Paper sx={{ p: { xs: 2, sm: 4 } }}>
                <Stack spacing={2}>
                    <Typography variant="h5" component="h1">Authenticator settings</Typography>
                    {enabled !== null && (
                        <Typography>
                            {enabled ? 'Authenticator is enabled. Email sign-in is still available.' : 'Set up Google Authenticator as another way to sign in.'}
                        </Typography>
                    )}
                    {error && <Alert severity="error">{error}</Alert>}
                    {message && <Alert severity="success">{message}</Alert>}
                    {setup && (
                        <>
                            <Typography>Scan this QR code with Google Authenticator, or enter the setup key manually.</Typography>
                            <Box component="img" src={setup.qr} alt="Authenticator setup QR code" sx={{ width: 240, maxWidth: '100%' }} />
                            <Typography sx={{ overflowWrap: 'anywhere' }}>Setup key: <code>{setup.secret}</code></Typography>
                        </>
                    )}
                    {stage !== 'idle' && (
                        <Stack component="form" spacing={2} onSubmit={submit}>
                            <TextField
                                label={stage === 'email' ? 'Email setup code' : 'Authenticator code'}
                                value={code}
                                onChange={(event) => setCode(event.target.value.replace(/[^0-9]/g, '').slice(0, 6))}
                                autoComplete="one-time-code"
                                inputProps={{ inputMode: 'numeric', maxLength: 6 }}
                                disabled={busy}
                            />
                            <Button type="submit" variant="contained" disabled={busy || code.length !== 6}>
                                {stage === 'email' ? 'Verify email code' : 'Activate Authenticator'}
                            </Button>
                        </Stack>
                    )}
                    {enabled !== null && (
                        <Button onClick={sendEmail} disabled={busy} variant={stage === 'idle' ? 'contained' : 'text'}>
                            {stage !== 'idle' ? 'Request a new email setup code' : enabled ? 'Replace authenticator' : 'Send email setup code'}
                        </Button>
                    )}
                </Stack>
            </Paper>
        </Container>
    );
}
