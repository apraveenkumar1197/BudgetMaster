import axios from 'axios';
import { RoutePath } from "../functionalities/RoutePath";
import LocalStorage from "../providers/LocalStorage";

axios.interceptors.response.use(
    function (response) {
        return response;
    },
    function (error) {
        if (error.response) {
            const status = error.response.status;
            if (status === 401 || status === 403) {
                LocalStorage.remove("accessToken");
                LocalStorage.remove("refreshToken");
                window.location.href = RoutePath.Login
            }
        }
        return Promise.reject(error);
    }
);

export default axios;
