import axios from 'axios';

const defaults = {
    withCredentials: true,
    withXSRFToken: true, // echo Laravel's XSRF-TOKEN cookie back as X-XSRF-TOKEN
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
};

/** JSON API under /api, authenticated by the Sanctum session cookie. */
export const http = axios.create({ ...defaults, baseURL: '/api' });

/** Root-relative client for /sanctum/csrf-cookie and /auth/*. */
export const web = axios.create(defaults);

let onUnauthorized = () => {};

export function setUnauthorizedHandler(handler) {
    onUnauthorized = handler;
}

http.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            onUnauthorized();
        }
        return Promise.reject(error);
    },
);

/** Laravel's 422 payload as { field: [messages] }, or {} for any other error. */
export function validationErrors(error) {
    return error?.response?.status === 422 ? (error.response.data.errors ?? {}) : {};
}

export function errorMessage(error) {
    return error?.response?.data?.message ?? error?.message ?? 'Something went wrong.';
}

export function isCancelled(error) {
    return axios.isCancel(error);
}
