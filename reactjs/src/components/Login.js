import React from "react";
import {useNavigate} from "react-router-dom";
import { MuiOtpInput } from 'mui-one-time-password-input'
import  LoginAPI  from '../repo/Login'

import {
    Box,
    Button,
    Container,
    Fade,
    Paper,
    TextField,
    ToggleButton, ToggleButtonGroup,
    Typography
} from "@mui/material";
import * as PropTypes from "prop-types";
import LocalStorage from "../providers/LocalStorage";

import {RoutePath} from "../functionalities/RoutePath";

function Copyright() {
    return null;
}

Copyright.propTypes = {sx: PropTypes.shape({mb: PropTypes.number, mt: PropTypes.number})};
export const Login = (props) => {
    const navigate = useNavigate()

    const [email, setEmail] = React.useState('')
    const [otp, setOtp] = React.useState('')
    const [method, setMethod] = React.useState('email');
    const [codeSent, setCodeSent] = React.useState(false);
    const [busy, setBusy] = React.useState(false);
    const enterCode = method === 'authenticator' || codeSent;

    function selectMethod(_, nextMethod) {
        if (!nextMethod) return;
        setMethod(nextMethod);
        setOtp('');
    }

    async function handleSubmit(event) {
        event.preventDefault();
        if (busy) return;

        setBusy(true);
        try {
            if (enterCode) {
                const { data } = await (method === 'authenticator'
                    ? LoginAPI.verifyAuthenticator(email.trim(), otp)
                    : LoginAPI.verifyOtp(email.trim(), otp));

                LocalStorage.accessToken(data.access_token);
                if (data.refresh_token) {
                    LocalStorage.refreshToken(data.refresh_token);
                } else {
                    LocalStorage.remove('refreshToken');
                }
                LocalStorage.set('is_registration_completed', data.is_registration_completed);
                props.setSnackbarMessage('Logged in successfully');
                navigate(RoutePath.RootPath, { replace: true });
            } else {
                const { data } = await LoginAPI.getOtp(email.trim());
                setCodeSent(true);
                props.setSnackbarMessage(data.msg);
            }
        } catch (err) {
            const data = err.response?.data;
            props.setSnackbarMessage(data?.errors?.code?.[0] ?? data?.msg ?? data?.message ?? 'Sign-in failed. Please try again.');
        } finally {
            props.setOpenSnackbar(true);
            setBusy(false);
        }
    }

    return <Box
        sx={{
            minHeight: '100vh',
            width: '100%',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            px: 2,
            py: {xs: 4, sm: 0},
            backgroundImage: 'linear-gradient(135deg, #4f46e5 0%, #6366f1 55%, #0d9488 130%)',
        }}>
        <Fade in timeout={500}>
            <Container component="main" maxWidth="xs" disableGutters>
                <Paper
                    elevation={0}
                    sx={{
                        borderRadius: 4,
                        p: {xs: 3, sm: 4},
                        boxShadow: '0 20px 45px rgba(30, 27, 58, 0.25)',
                    }}>
            <Box
                sx={{
                    display: 'flex',
                    flexDirection: 'column',
                    alignItems: 'center',
                }}>
                <Typography component="h1" variant="h5" sx={{fontWeight: 700, mb: 0.5}}>
                    Welcome back
                </Typography>
                <Typography variant="body2" color="text.secondary" sx={{mb: 1}}>
                    Sign in to BudgetMaster
                </Typography>
                <Box component="form" sx={{width: '100%'}} onSubmit={handleSubmit}>
                    <ToggleButtonGroup
                        value={method}
                        exclusive
                        fullWidth
                        size="small"
                        onChange={selectMethod}
                        aria-label="Sign-in method"
                        disabled={busy}
                    >
                        <ToggleButton value="email">Email</ToggleButton>
                        <ToggleButton value="authenticator">Authenticator</ToggleButton>
                    </ToggleButtonGroup>
                    <TextField
                        value={email}
                        onChange={(event) => {
                            setEmail(event.target.value);
                            setCodeSent(false);
                            setOtp('');
                        }}
                        margin="normal"
                        required
                        fullWidth
                        disabled={busy}
                        type="email"
                        label="Email Address"
                        autoComplete="email"
                        autoFocus
                    />
                    {enterCode && (
                        <>
                            <Typography variant="body2" sx={{mb: 1}}>
                                {method === 'authenticator' ? 'Enter the code from Google Authenticator.' : 'Enter the code sent to your email.'}
                            </Typography>
                            <MuiOtpInput
                                length={6}
                                value={otp}
                                onChange={(value) => setOtp(value.replace(/[^0-9]/g, ''))}
                                TextFieldsProps={{
                                    disabled: busy,
                                    type: 'tel',
                                    inputProps: { inputMode: 'numeric', pattern: '[0-9]*' },
                                }}
                            />
                        </>
                    )}
                    <Button
                        type="submit"
                        disabled={busy || !email.trim() || (enterCode && otp.length !== 6)}
                        fullWidth
                        variant="contained"
                        sx={{mt: 3, mb: 2}}
                    >
                        {enterCode ? 'Sign In' : 'Send email code'}
                    </Button>
                </Box>
            </Box>
            <Copyright sx={{ mt: 8, mb: 4 }} />
                </Paper>
            </Container>
        </Fade>
    </Box>
}