import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.withCredentials = true;

function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
}

if (typeof window !== 'undefined' && !getCookie('XSRF-TOKEN')) {
    // Pre-fetch CSRF cookie for Sanctum stateful auth
    axios.get('/sanctum/csrf-cookie').catch(() => {});
}
