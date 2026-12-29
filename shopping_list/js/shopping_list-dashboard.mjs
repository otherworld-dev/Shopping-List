const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=[window.OC.filePath('shopping_list', '', 'js/vue.runtime.esm-bundler-BnhFBkqP.chunk.mjs'),window.OC.filePath('shopping_list', '', 'js/runtime-dom.esm-bundler-BKddG7UZ.chunk.mjs'),window.OC.filePath('shopping_list', '', 'js/DashboardList-DkQ4Yu2N.chunk.mjs'),window.OC.filePath('shopping_list', '', 'js/preload-helper-CqKDVBGP.chunk.mjs'),window.OC.filePath('shopping_list', '', 'js/itemSort-ChEuYz-U.chunk.mjs'),window.OC.filePath('shopping_list', '', 'css/DashboardList-BZyFjLzO.chunk.css')])))=>i.map(i=>d[i]);
const appName = "shopping_list";
const appVersion = "1.16.0";
import { _ as __vitePreload } from "./preload-helper-CqKDVBGP.chunk.mjs";
const WIDGET_ID = "shopping_list_items";
function register() {
  window.OCA?.Dashboard?.register(WIDGET_ID, async (el) => {
    const [{ createApp }, { default: DashboardList }] = await Promise.all([
      __vitePreload(() => import("./vue.runtime.esm-bundler-BnhFBkqP.chunk.mjs"), true ? __vite__mapDeps([0,1]) : void 0, import.meta.url),
      __vitePreload(() => import("./DashboardList-DkQ4Yu2N.chunk.mjs"), true ? __vite__mapDeps([2,3,1,4,5]) : void 0, import.meta.url)
    ]);
    createApp(DashboardList).mount(el);
  });
}
if (document.readyState === "complete") {
  register();
} else {
  document.addEventListener("DOMContentLoaded", register);
}
//# sourceMappingURL=shopping_list-dashboard.mjs.map
