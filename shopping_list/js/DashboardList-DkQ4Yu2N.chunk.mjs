const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=[window.OC.filePath('shopping_list', '', 'js/index-CkpmUUbg.chunk.mjs'),window.OC.filePath('shopping_list', '', 'js/itemSort-ChEuYz-U.chunk.mjs'),window.OC.filePath('shopping_list', '', 'js/runtime-dom.esm-bundler-BKddG7UZ.chunk.mjs'),window.OC.filePath('shopping_list', '', 'js/useCollapsedAreas-8ScqLuZs.chunk.mjs'),window.OC.filePath('shopping_list', '', 'css/useCollapsedAreas-Bde3_OpS.chunk.css')])))=>i.map(i=>d[i]);
const appName = "shopping_list";
const appVersion = "1.16.0";
import { _ as __vitePreload } from "./preload-helper-CqKDVBGP.chunk.mjs";
import { g as defineComponent, y as ref, a0 as onMounted, aC as onBeforeUnmount, o as openBlock, c as createElementBlock, a as createBaseVNode, t as toDisplayString, k as unref, F as Fragment, q as renderList, f as createCommentVNode, n as normalizeClass, w as withDirectives, a4 as vModelText, a2 as withKeys, a3 as withModifiers, aa as shallowRef, x as computed } from "./runtime-dom.esm-bundler-BKddG7UZ.chunk.mjs";
import { k as groupOpenItems, t as translate, f as browserStorage, p as generateUrl, b as api, P as Permission, c as getLanguage, l as loadOpenSort, _ as _export_sfc } from "./itemSort-ChEuYz-U.chunk.mjs";
const DASHBOARD_LIST_KEY = "shopping_list.dashboardList";
function loadDashboardList(storage) {
  try {
    const raw = storage?.getItem(DASHBOARD_LIST_KEY) ?? "";
    return /^[1-9]\d*$/.test(raw) ? Number(raw) : null;
  } catch {
    return null;
  }
}
function saveDashboardList(storage, listId) {
  try {
    storage?.setItem(DASHBOARD_LIST_KEY, String(listId));
  } catch {
  }
}
function pickList(lists, wanted) {
  return lists.find((list) => list.id === wanted) ?? lists[0] ?? null;
}
function widgetItems(items, areas, sort, language, keep) {
  const shown = items.filter((item) => !item.checked || keep.has(item.id)).sort((a, b) => a.sortOrder - b.sortOrder);
  return groupOpenItems(shown, areas, sort, language).flatMap((group) => group.items);
}
function amount(item) {
  if (!item.quantity || item.quantity === "1" && !item.unit) return "";
  return item.unit ? `${item.quantity} ${item.unit}` : item.quantity;
}
const _hoisted_1 = {
  key: 0,
  class: "dashboard-list__loading icon-loading"
};
const _hoisted_2 = {
  key: 1,
  class: "dashboard-list__empty"
};
const _hoisted_3 = ["href"];
const _hoisted_4 = ["aria-label", "value"];
const _hoisted_5 = ["value"];
const _hoisted_6 = {
  key: 0,
  class: "dashboard-list__items"
};
const _hoisted_7 = ["checked", "disabled", "onChange"];
const _hoisted_8 = ["title"];
const _hoisted_9 = {
  key: 0,
  class: "dashboard-list__quantity"
};
const _hoisted_10 = {
  key: 1,
  class: "dashboard-list__empty"
};
const _hoisted_11 = {
  key: 2,
  class: "dashboard-list__error",
  role: "alert"
};
const _hoisted_12 = ["placeholder", "aria-label", "onKeydown"];
const _hoisted_13 = ["href"];
const REFRESH_MS = 3e4;
const KEEP_TICKED_MS = 5e3;
const _sfc_main = /* @__PURE__ */ defineComponent({
  __name: "DashboardList",
  setup(__props) {
    const noListsText = translate("shopping_list", "No shopping lists yet");
    const nothingText = translate("shopping_list", "Nothing to buy");
    const pickerLabel = translate("shopping_list", "Choose a list");
    const addLabel = translate("shopping_list", "Add an item to list...");
    const openAppText = translate("shopping_list", "Open Shopping List");
    const openListText = translate("shopping_list", "Open list");
    const root = ref(null);
    const loading = ref(true);
    const error = ref("");
    const lists = shallowRef([]);
    const items = ref([]);
    const areas = shallowRef([]);
    const listId = ref(loadDashboardList(browserStorage()));
    const newItem = ref("");
    const keep = ref(/* @__PURE__ */ new Map());
    const appUrl = generateUrl("/apps/shopping_list/");
    const list = computed(() => pickList(lists.value, listId.value));
    const listUrl = computed(() => `${appUrl}?list=${list.value?.id}`);
    const canEdit = computed(() => list.value?.permission === Permission.WRITE);
    const shown = computed(
      () => widgetItems(items.value, areas.value, loadOpenSort(browserStorage()), getLanguage(), new Set(keep.value.keys()))
    );
    let changesUnderWay = 0;
    let loadNumber = 0;
    async function load() {
      if (changesUnderWay > 0) return;
      const thisLoad = ++loadNumber;
      const current = () => thisLoad === loadNumber;
      try {
        const allLists = (await api.lists.getAll()).data.ocs.data;
        const target = pickList(allLists, listId.value);
        const [newItems, newAreas] = target === null ? [[], []] : await Promise.all([
          api.items.getAll(target.id).then((response) => response.data.ocs.data),
          api.areas.getForList(target.id).then((response) => response.data.ocs.data)
        ]);
        if (!current()) return;
        lists.value = allLists;
        items.value = newItems;
        areas.value = newAreas;
        error.value = "";
      } catch (e) {
        if (!current()) return;
        error.value = translate("shopping_list", "Failed to load shopping lists");
        console.error(e);
      }
      loading.value = false;
    }
    async function change(send, failed) {
      changesUnderWay++;
      loadNumber++;
      let message = "";
      try {
        await send();
      } catch (e) {
        message = translate("shopping_list", "Failed to update item");
        failed();
        console.error(e);
      }
      changesUnderWay--;
      await load();
      if (message) error.value = message;
    }
    function dropKept(id) {
      clearTimeout(keep.value.get(id));
      keep.value.delete(id);
    }
    function onTick(item) {
      const checked = !item.checked;
      item.checked = checked;
      dropKept(item.id);
      if (checked) {
        keep.value.set(item.id, setTimeout(() => dropKept(item.id), KEEP_TICKED_MS));
      }
      change(() => api.items.check(item.listId, item.id, checked), () => {
        item.checked = !checked;
        dropKept(item.id);
      });
    }
    function onAdd() {
      const text = newItem.value.trim();
      const target = list.value;
      if (text === "" || target === null) return;
      newItem.value = "";
      change(() => api.items.create(target.id, { text }), () => {
        if (newItem.value === "") newItem.value = text;
      });
    }
    function onPick(event) {
      listId.value = Number(event.target.value);
      saveDashboardList(browserStorage(), listId.value);
      items.value = [];
      loading.value = true;
      loadNumber++;
      load();
    }
    function refresh() {
      if (!root.value?.isConnected) {
        stop();
        return;
      }
      if (!document.hidden) load();
    }
    let timer;
    function stop() {
      clearInterval(timer);
      document.removeEventListener("visibilitychange", refresh);
    }
    onMounted(() => {
      load();
      timer = setInterval(refresh, REFRESH_MS);
      document.addEventListener("visibilitychange", refresh);
      const oc = window.OC;
      if (oc?.config?.notify_push) {
        __vitePreload(async () => {
          const { listen } = await import("./index-CkpmUUbg.chunk.mjs").then((n) => n.i);
          return { listen };
        }, true ? __vite__mapDeps([0,1,2,3,4]) : void 0, import.meta.url).then(({ listen }) => {
          listen("shopping_list_item_update", refresh);
          listen("shopping_list_list_update", refresh);
          listen("shopping_list_share_update", refresh);
        }).catch(() => {
        });
      }
    });
    onBeforeUnmount(stop);
    return (_ctx, _cache) => {
      return openBlock(), createElementBlock("div", {
        ref_key: "root",
        ref: root,
        class: "dashboard-list"
      }, [
        loading.value ? (openBlock(), createElementBlock("div", _hoisted_1)) : !list.value ? (openBlock(), createElementBlock("div", _hoisted_2, [
          createBaseVNode("p", null, toDisplayString(error.value || unref(noListsText)), 1),
          createBaseVNode("a", {
            class: "button",
            href: unref(appUrl)
          }, toDisplayString(unref(openAppText)), 9, _hoisted_3)
        ])) : (openBlock(), createElementBlock(Fragment, { key: 2 }, [
          createBaseVNode("select", {
            class: "dashboard-list__picker",
            "aria-label": unref(pickerLabel),
            value: list.value.id,
            onChange: onPick
          }, [
            (openBlock(true), createElementBlock(Fragment, null, renderList(lists.value, (option) => {
              return openBlock(), createElementBlock("option", {
                key: option.id,
                value: option.id
              }, toDisplayString(option.title), 9, _hoisted_5);
            }), 128))
          ], 40, _hoisted_4),
          shown.value.length > 0 ? (openBlock(), createElementBlock("ul", _hoisted_6, [
            (openBlock(true), createElementBlock(Fragment, null, renderList(shown.value, (item) => {
              return openBlock(), createElementBlock("li", {
                key: item.id
              }, [
                createBaseVNode("label", {
                  class: normalizeClass(["dashboard-list__item", { "dashboard-list__item--checked": item.checked }])
                }, [
                  createBaseVNode("input", {
                    type: "checkbox",
                    checked: item.checked,
                    disabled: !canEdit.value,
                    onChange: ($event) => onTick(item)
                  }, null, 40, _hoisted_7),
                  createBaseVNode("span", {
                    class: "dashboard-list__name",
                    title: item.name
                  }, toDisplayString(item.name), 9, _hoisted_8),
                  unref(amount)(item) ? (openBlock(), createElementBlock("span", _hoisted_9, toDisplayString(unref(amount)(item)), 1)) : createCommentVNode("", true)
                ], 2)
              ]);
            }), 128))
          ])) : (openBlock(), createElementBlock("p", _hoisted_10, toDisplayString(unref(nothingText)), 1)),
          error.value ? (openBlock(), createElementBlock("p", _hoisted_11, toDisplayString(error.value), 1)) : createCommentVNode("", true),
          canEdit.value ? withDirectives((openBlock(), createElementBlock("input", {
            key: 3,
            "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => newItem.value = $event),
            class: "dashboard-list__add",
            type: "text",
            enterkeyhint: "send",
            placeholder: unref(addLabel),
            "aria-label": unref(addLabel),
            onKeydown: withKeys(withModifiers(onAdd, ["prevent"]), ["enter"])
          }, null, 40, _hoisted_12)), [
            [vModelText, newItem.value]
          ]) : createCommentVNode("", true),
          createBaseVNode("a", {
            class: "dashboard-list__open",
            href: listUrl.value
          }, toDisplayString(unref(openListText)), 9, _hoisted_13)
        ], 64))
      ], 512);
    };
  }
});
const DashboardList = /* @__PURE__ */ _export_sfc(_sfc_main, [["__scopeId", "data-v-85633f98"]]);
export {
  DashboardList as default
};
//# sourceMappingURL=DashboardList-DkQ4Yu2N.chunk.mjs.map
