// The site as an installable app: the browser offers the installation itself. This registers the
// worker that makes it possible, and says when the connection is lost.
const ui = () => document.querySelector('.zad')?.ZadUI;

window.addEventListener('offline', () => ui()?.toast('انقطع الاتصال بالإنترنت — لن يُحفظ أي تغيير حتى يعود', { summary: 'لا يوجد اتصال', severity: 'danger' }));
window.addEventListener('online', () => ui()?.toast('عاد الاتصال بالإنترنت', { severity: 'success' }));

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
