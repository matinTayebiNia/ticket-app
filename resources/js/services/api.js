import axios from 'axios';

/**
 * Thin Axios wrapper — components never build URLs inline. Session-cookie
 * auth (same-origin, no Sanctum token), CSRF handled by Axios's default
 * XSRF-TOKEN cookie -> X-XSRF-TOKEN header behavior. See CLAUDE.md §17.
 */
const api = axios.create({
    baseURL: '/api/v1',
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
    },
});

/**
 * @typedef {Object} ApiError
 * @property {number} status
 * @property {string} message
 * @property {Record<string, string[]>=} errors  Laravel 422 field errors.
 */

api.interceptors.response.use(
    (response) => response,
    (error) => {
        /** @type {ApiError} */
        const normalized = {
            status: error.response?.status ?? 0,
            message: error.response?.data?.message ?? 'ارتباط با سرور برقرار نشد.',
            errors: error.response?.data?.errors,
        };

        return Promise.reject(normalized);
    },
);

export default api;
