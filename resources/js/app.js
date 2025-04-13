import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp, Link, Head } from '@inertiajs/vue3'; // تأكد من استيراد Link و Head
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy'; // تأكد من مسار Ziggy الصحيح

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue); // استخدام ZiggyVue مع الكائن app

        // --- تعريف الدالة المساعدة $can ---
        app.config.globalProperties.$can = (permissionName) => {
            // الوصول لبيانات المستخدم وصلاحياته من props الصفحة
            const user = props.initialPage.props.auth?.user;
            // التحقق من وجود المستخدم ووجود مصفوفة الصلاحيات وأن الصلاحية المطلوبة مضمنة
            return user && user.permissions && user.permissions.includes(permissionName);
        };
        // يمكنك تعريف $hasRole بنفس الطريقة إذا احتجت
        app.config.globalProperties.$hasRole = (roleName) => {
            const user = props.initialPage.props.auth?.user;
            return user && user.roles && user.roles.includes(roleName);
        };
        // ---------------------------------

        app.mount(el);
        // إعادة مثيل التطبيق (إذا كنت تستخدم SSR أو تحسينات أخرى)
        // return app;
    },
    progress: {
        color: '#4B5563',
    },
});