import Base from './Base'


class LoginAPI {
    static getOtp = (email) => {
        return Base.post('auth/otp/get',{email: email},false)
    }
    static verifyOtp = (email,otp) => {
        return Base.post('auth/otp/verify',{email: email, otp: otp},false)
    }
    static verifyAuthenticator = (email, code) =>
        Base.post('auth/authenticator/login', { email, code }, false);
    static authenticatorStatus = () => Base.get('auth/authenticator/status');
    static sendAuthenticatorSetupCode = () => Base.post('auth/authenticator/email');
    static startAuthenticatorSetup = (code) => Base.post('auth/authenticator/setup', { code });
    static confirmAuthenticatorSetup = (code) => Base.post('auth/authenticator/confirm', { code });
    static checkAuth = () => {
        return Base.post('auth/check',{})
    }
    static logout = () => {
        return Base.post('auth/logout',{})
    }
}

export default LoginAPI
