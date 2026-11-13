import "../css/app.css";

import { createInertiaApp, usePage } from "@inertiajs/vue3";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { createApp, h } from "vue";
import { watchDisplayPreferences } from "@/Composables/useDisplayPreferences";
import { ZiggyVue } from "../../vendor/tightenco/ziggy";

const configuredName = import.meta.env.VITE_APP_NAME;
const appName =
    configuredName && configuredName !== "Laravel"
        ? configuredName
        : "Folio Commerce";

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob("./Pages/**/*.vue"),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({
            setup() {
                const page = usePage();
                watchDisplayPreferences(page, props.initialPage.props.display);
                return () => h(App, props);
            },
        })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: "#23634e",
    },
});
