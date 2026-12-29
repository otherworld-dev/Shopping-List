const appName = "shopping_list";
const appVersion = "1.15.0";
import { g as defineComponent, a0 as onMounted, y as ref, $ as watch, o as openBlock, c as createElementBlock, a as createBaseVNode, t as toDisplayString, w as withDirectives, a4 as vModelText, k as unref, n as normalizeClass, f as createCommentVNode, a2 as withKeys, a3 as withModifiers, b as createVNode, F as Fragment, q as renderList, a5 as normalizeStyle, a9 as vShow, z as createTextVNode, d as createBlock, x as computed, ad as createApp } from "./runtime-dom.esm-bundler-dXnZ4yXB.chunk.mjs";
import { K as useCollapsedAreas, F as createIngredientParser, p as getParsingPack, d as NcLoadingIcon, M as mdiChevronDown, a as NcIconSvgWrapper, C as ImageViewer, V as publicItemImageUrl, D as attribution, t as tickFrom, r as NO_TICK, l as loadState, T as createPinia, U as offlinePersistPlugin } from "./useCollapsedAreas-DGhlQ_KK.chunk.mjs";
import { f as browserStorage, t as translate, q as publicApi, P as Permission, j as sortBought, c as getLanguage, _ as _export_sfc } from "./itemSort-DFDaDOav.chunk.mjs";
const KEY = "shopping_list_guest_name";
function readGuestName(storage = browserStorage()) {
  try {
    return storage?.getItem(KEY) ?? "";
  } catch {
    return "";
  }
}
function writeGuestName(name, storage = browserStorage()) {
  try {
    if (name.trim()) {
      storage?.setItem(KEY, name.trim());
    } else {
      storage?.removeItem(KEY);
    }
  } catch {
  }
}
const _hoisted_1$1 = { class: "public-list" };
const _hoisted_2$1 = ["required", "aria-invalid", "aria-describedby", "placeholder", "aria-label"];
const _hoisted_3$1 = {
  key: 1,
  id: "public-list-name-needed",
  role: "alert",
  class: "public-list__name-needed"
};
const _hoisted_4$1 = { class: "public-list__card" };
const _hoisted_5$1 = {
  key: 0,
  class: "public-list__editor"
};
const _hoisted_6$1 = ["placeholder", "onKeydown"];
const _hoisted_7$1 = {
  key: 1,
  class: "public-list__loading"
};
const _hoisted_8$1 = {
  key: 0,
  class: "public-list__empty"
};
const _hoisted_9$1 = ["aria-expanded", "aria-controls", "onClick"];
const _hoisted_10 = { class: "public-list__area-count" };
const _hoisted_11 = ["id"];
const _hoisted_12 = { class: "public-list__check" };
const _hoisted_13 = ["checked", "disabled", "onChange"];
const _hoisted_14 = ["aria-label", "onClick"];
const _hoisted_15 = ["src", "onError"];
const _hoisted_16 = {
  key: 1,
  class: "public-list__quantity"
};
const _hoisted_17 = ["title"];
const _hoisted_18 = { class: "public-list__by-name" };
const _hoisted_19 = {
  key: 0,
  class: "public-list__by-guest"
};
const _hoisted_20 = {
  key: 1,
  class: "public-list__by-guest public-list__by-app"
};
const _hoisted_21 = {
  key: 3,
  class: "public-list__area"
};
const _hoisted_22 = {
  key: 2,
  class: "public-list__bought"
};
const _hoisted_23 = { class: "public-list__toggle" };
const _hoisted_24 = {
  key: 0,
  class: "public-list__bought-card"
};
const _hoisted_25 = { class: "public-list__check" };
const _hoisted_26 = ["disabled", "onChange"];
const _hoisted_27 = ["aria-label", "onClick"];
const _hoisted_28 = ["src", "onError"];
const _hoisted_29 = {
  key: 1,
  class: "public-list__quantity"
};
const _hoisted_30 = { class: "public-list__name public-list__name--checked" };
const _hoisted_31 = ["title"];
const _hoisted_32 = { class: "public-list__by-name" };
const _hoisted_33 = {
  key: 0,
  class: "public-list__by-guest"
};
const _hoisted_34 = {
  key: 1,
  class: "public-list__by-guest public-list__by-app"
};
const _hoisted_35 = {
  key: 3,
  class: "public-list__area"
};
const _sfc_main$1 = /* @__PURE__ */ defineComponent({
  __name: "PublicListView",
  props: {
    token: {},
    title: {},
    permission: {},
    requireGuestName: { type: Boolean }
  },
  setup(__props) {
    const props = __props;
    const items = ref([]);
    const areas = ref([]);
    const loading = ref(true);
    const showChecked = ref(true);
    const emptyText = translate("shopping_list", "No items yet");
    const uncategorizedText = translate("shopping_list", "Uncategorized");
    const boughtText = translate("shopping_list", "Checked off");
    const addItemText = translate("shopping_list", "Add an item to list...");
    const viewImageLabel = translate("shopping_list", "View image");
    const editorRef = ref(null);
    const newItemName = ref("");
    const canEdit = computed(() => props.permission >= Permission.WRITE);
    const brokenThumbs = ref(/* @__PURE__ */ new Set());
    const viewerItem = ref(null);
    const viewerUrl = computed(() => viewerItem.value ? publicItemImageUrl(props.token, viewerItem.value, "full") : null);
    function thumbUrl(item) {
      if (brokenThumbs.value.has(item.id)) return null;
      return publicItemImageUrl(props.token, item, "thumbnail");
    }
    const uncheckedItems = computed(() => items.value.filter((i) => !i.checked));
    const checkedItems = computed(() => sortBought(items.value.filter((i) => i.checked), "area", areas.value, getLanguage()));
    const areaGroups = computed(() => {
      const unchecked = uncheckedItems.value;
      if (unchecked.length === 0) return [];
      const grouped = /* @__PURE__ */ new Map();
      for (const item of unchecked) {
        const key = item.shopAreaId;
        if (!grouped.has(key)) grouped.set(key, []);
        grouped.get(key).push(item);
      }
      const result = [];
      for (const area of areas.value) {
        const areaItems = grouped.get(area.id);
        if (areaItems && areaItems.length > 0) {
          result.push({ areaId: area.id, areaName: area.name, areaColor: area.color, items: areaItems });
          grouped.delete(area.id);
        }
      }
      const uncategorized = [];
      for (const [, groupItems] of grouped) {
        uncategorized.push(...groupItems);
      }
      if (uncategorized.length > 0) {
        result.push({ areaId: null, areaName: null, areaColor: null, items: uncategorized });
      }
      return result;
    });
    const { isCollapsed, toggle: toggleArea } = useCollapsedAreas(
      () => areas.value[0]?.listId ?? items.value[0]?.listId ?? null
    );
    function hasHeader(group) {
      return !!group.areaName || areaGroups.value.length > 1;
    }
    function isGroupCollapsed(group) {
      return hasHeader(group) && isCollapsed(group.areaId);
    }
    function groupElementId(group) {
      return `public-list-area-${group.areaId ?? "none"}`;
    }
    function getAreaName(areaId) {
      if (areaId === null) return null;
      return areas.value.find((a) => a.id === areaId)?.name ?? null;
    }
    function getAreaColor(areaId) {
      if (areaId === null) return null;
      return areas.value.find((a) => a.id === areaId)?.color ?? null;
    }
    onMounted(async () => {
      try {
        const [itemsRes, areasRes] = await Promise.all([
          publicApi.getItems(props.token),
          publicApi.getAreas(props.token)
        ]);
        items.value = itemsRes.data.ocs.data;
        areas.value = areasRes.data.ocs.data;
      } catch (e) {
        console.error("Failed to load public list", e);
      } finally {
        loading.value = false;
      }
    });
    const guestName = ref(readGuestName());
    const guestNameRef = ref(null);
    const nameRequired = ref(props.requireGuestName === true);
    const nameMissing = ref(false);
    const yourNameText = computed(() => nameRequired.value ? translate("shopping_list", "Your name") : translate("shopping_list", "Your name (optional)"));
    const nameNeededText = translate("shopping_list", "Enter your name to add or check off items");
    watch(guestName, (name) => {
      if (name.trim()) nameMissing.value = false;
    });
    function nameToSend() {
      const name = guestName.value.trim();
      if (name) return name;
      if (!nameRequired.value) return void 0;
      nameMissing.value = true;
      guestNameRef.value?.focus();
      return null;
    }
    function refusedForName(e) {
      const err = e;
      if (err.response?.status !== 400 || err.response.data?.ocs?.data?.message !== "Name required") return false;
      nameRequired.value = true;
      nameMissing.value = true;
      guestNameRef.value?.focus();
      return true;
    }
    const guestText = translate("shopping_list", "guest");
    const appText = translate("shopping_list", "app");
    function byline(item) {
      const names = attribution(item, null, true);
      return item.checked ? names.checked : names.added;
    }
    function bylineTitle(item) {
      const by = byline(item);
      if (!by?.app || !by.account) return by?.name;
      return translate("shopping_list", "{account}, through {label}", { account: by.account, label: by.name });
    }
    const { parseIngredient } = createIngredientParser(getParsingPack());
    async function onAddItem() {
      const line = newItemName.value.trim();
      if (!line) return;
      const { name, quantity } = parseIngredient(line);
      if (!name) return;
      const who = nameToSend();
      if (who === null) return;
      newItemName.value = "";
      try {
        const amount = quantity ? { quantity, quantityExplicit: true } : {};
        const response = await publicApi.createItem(props.token, { name, ...amount, guestName: who });
        items.value.push(response.data.ocs.data);
      } catch (e) {
        if (refusedForName(e)) {
          newItemName.value = line;
          return;
        }
        console.error("Failed to add item", e);
      }
      editorRef.value?.focus();
    }
    async function onToggleCheck(item) {
      const newChecked = !item.checked;
      const who = newChecked ? nameToSend() : void 0;
      if (who === null) return;
      const previousTick = tickFrom(item);
      item.checked = newChecked;
      if (!newChecked) {
        Object.assign(item, NO_TICK);
      }
      try {
        const response = await publicApi.checkItem(props.token, item.id, newChecked, who);
        Object.assign(item, tickFrom(response.data.ocs.data));
      } catch (e) {
        refusedForName(e);
        item.checked = !newChecked;
        Object.assign(item, previousTick);
      }
    }
    return (_ctx, _cache) => {
      return openBlock(), createElementBlock("div", _hoisted_1$1, [
        createBaseVNode("h2", null, toDisplayString(__props.title), 1),
        canEdit.value ? withDirectives((openBlock(), createElementBlock("input", {
          key: 0,
          ref_key: "guestNameRef",
          ref: guestNameRef,
          "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => guestName.value = $event),
          type: "text",
          maxlength: "40",
          autocomplete: "nickname",
          required: nameRequired.value,
          "aria-invalid": nameMissing.value,
          "aria-describedby": nameMissing.value ? "public-list-name-needed" : void 0,
          placeholder: yourNameText.value,
          "aria-label": yourNameText.value,
          class: normalizeClass(["public-list__guest-name", { "public-list__guest-name--missing": nameMissing.value }]),
          onChange: _cache[1] || (_cache[1] = ($event) => unref(writeGuestName)(guestName.value))
        }, null, 42, _hoisted_2$1)), [
          [vModelText, guestName.value]
        ]) : createCommentVNode("", true),
        nameMissing.value ? (openBlock(), createElementBlock("p", _hoisted_3$1, toDisplayString(unref(nameNeededText)), 1)) : createCommentVNode("", true),
        createBaseVNode("div", _hoisted_4$1, [
          canEdit.value ? (openBlock(), createElementBlock("div", _hoisted_5$1, [
            _cache[5] || (_cache[5] = createBaseVNode("span", { class: "public-list__editor-plus" }, "+", -1)),
            withDirectives(createBaseVNode("input", {
              ref_key: "editorRef",
              ref: editorRef,
              "onUpdate:modelValue": _cache[2] || (_cache[2] = ($event) => newItemName.value = $event),
              type: "text",
              enterkeyhint: "send",
              placeholder: unref(addItemText),
              class: "public-list__editor-input",
              onKeydown: withKeys(withModifiers(onAddItem, ["prevent"]), ["enter"])
            }, null, 40, _hoisted_6$1), [
              [vModelText, newItemName.value]
            ])
          ])) : createCommentVNode("", true),
          loading.value ? (openBlock(), createElementBlock("div", _hoisted_7$1, [
            createVNode(unref(NcLoadingIcon))
          ])) : (openBlock(), createElementBlock(Fragment, { key: 2 }, [
            uncheckedItems.value.length === 0 && checkedItems.value.length === 0 ? (openBlock(), createElementBlock("div", _hoisted_8$1, toDisplayString(unref(emptyText)), 1)) : createCommentVNode("", true),
            (openBlock(true), createElementBlock(Fragment, null, renderList(areaGroups.value, (group) => {
              return openBlock(), createElementBlock("div", {
                key: group.areaId ?? "none",
                class: "public-list__area-group"
              }, [
                hasHeader(group) ? (openBlock(), createElementBlock("button", {
                  key: 0,
                  type: "button",
                  class: "public-list__area-header",
                  style: normalizeStyle(group.areaColor ? { borderInlineStartColor: group.areaColor } : {}),
                  "aria-expanded": !isGroupCollapsed(group),
                  "aria-controls": groupElementId(group),
                  onClick: ($event) => unref(toggleArea)(group.areaId)
                }, [
                  createVNode(unref(NcIconSvgWrapper), {
                    path: unref(mdiChevronDown),
                    size: 18,
                    class: normalizeClass(["public-list__area-chevron", { "public-list__area-chevron--collapsed": isGroupCollapsed(group) }])
                  }, null, 8, ["path", "class"]),
                  createBaseVNode("span", {
                    class: normalizeClass(["public-list__area-name", { "public-list__area-name--muted": !group.areaName }])
                  }, toDisplayString(group.areaName || unref(uncategorizedText)), 3),
                  createBaseVNode("span", _hoisted_10, toDisplayString(group.items.length), 1)
                ], 12, _hoisted_9$1)) : createCommentVNode("", true),
                withDirectives(createBaseVNode("div", {
                  id: groupElementId(group),
                  class: "public-list__items"
                }, [
                  (openBlock(true), createElementBlock(Fragment, null, renderList(group.items, (item) => {
                    return openBlock(), createElementBlock("div", {
                      key: item.id,
                      class: normalizeClass(["public-list__item", { "public-list__item--checked": item.checked, "public-list__item--with-by": byline(item) }])
                    }, [
                      createBaseVNode("label", _hoisted_12, [
                        createBaseVNode("input", {
                          type: "checkbox",
                          checked: item.checked,
                          disabled: !canEdit.value,
                          onChange: ($event) => onToggleCheck(item)
                        }, null, 40, _hoisted_13)
                      ]),
                      thumbUrl(item) ? (openBlock(), createElementBlock("button", {
                        key: 0,
                        type: "button",
                        class: "public-list__thumb",
                        "aria-label": unref(viewImageLabel),
                        onClick: ($event) => viewerItem.value = item
                      }, [
                        createBaseVNode("img", {
                          src: thumbUrl(item),
                          alt: "",
                          draggable: "false",
                          loading: "lazy",
                          decoding: "async",
                          onError: ($event) => brokenThumbs.value.add(item.id)
                        }, null, 40, _hoisted_15)
                      ], 8, _hoisted_14)) : createCommentVNode("", true),
                      item.quantity ? (openBlock(), createElementBlock("span", _hoisted_16, toDisplayString(item.quantity) + toDisplayString(item.unit ? " " + item.unit : ""), 1)) : createCommentVNode("", true),
                      createBaseVNode("span", {
                        class: normalizeClass(["public-list__name", { "public-list__name--checked": item.checked }])
                      }, toDisplayString(item.name), 3),
                      byline(item) ? (openBlock(), createElementBlock("span", {
                        key: 2,
                        class: "public-list__by",
                        title: bylineTitle(item)
                      }, [
                        createBaseVNode("span", _hoisted_18, toDisplayString(byline(item).name), 1),
                        byline(item).guest ? (openBlock(), createElementBlock("span", _hoisted_19, toDisplayString(unref(guestText)), 1)) : byline(item).app ? (openBlock(), createElementBlock("span", _hoisted_20, toDisplayString(unref(appText)), 1)) : createCommentVNode("", true)
                      ], 8, _hoisted_17)) : createCommentVNode("", true),
                      getAreaName(item.shopAreaId) ? (openBlock(), createElementBlock("span", _hoisted_21, [
                        getAreaColor(item.shopAreaId) ? (openBlock(), createElementBlock("span", {
                          key: 0,
                          class: "public-list__area-dot",
                          style: normalizeStyle({ backgroundColor: getAreaColor(item.shopAreaId) })
                        }, null, 4)) : createCommentVNode("", true),
                        createTextVNode(" " + toDisplayString(getAreaName(item.shopAreaId)), 1)
                      ])) : createCommentVNode("", true)
                    ], 2);
                  }), 128))
                ], 8, _hoisted_11), [
                  [vShow, !isGroupCollapsed(group)]
                ])
              ]);
            }), 128))
          ], 64))
        ]),
        !loading.value && checkedItems.value.length > 0 ? (openBlock(), createElementBlock("div", _hoisted_22, [
          createBaseVNode("h3", {
            onClick: _cache[3] || (_cache[3] = ($event) => showChecked.value = !showChecked.value)
          }, [
            createTextVNode(toDisplayString(unref(boughtText)) + " (" + toDisplayString(checkedItems.value.length) + ") ", 1),
            createBaseVNode("span", _hoisted_23, toDisplayString(showChecked.value ? "▾" : "▸"), 1)
          ]),
          showChecked.value ? (openBlock(), createElementBlock("div", _hoisted_24, [
            (openBlock(true), createElementBlock(Fragment, null, renderList(checkedItems.value, (item) => {
              return openBlock(), createElementBlock("div", {
                key: item.id,
                class: normalizeClass(["public-list__item public-list__item--checked", { "public-list__item--with-by": byline(item) }])
              }, [
                createBaseVNode("label", _hoisted_25, [
                  createBaseVNode("input", {
                    type: "checkbox",
                    checked: true,
                    disabled: !canEdit.value,
                    onChange: ($event) => onToggleCheck(item)
                  }, null, 40, _hoisted_26)
                ]),
                thumbUrl(item) ? (openBlock(), createElementBlock("button", {
                  key: 0,
                  type: "button",
                  class: "public-list__thumb",
                  "aria-label": unref(viewImageLabel),
                  onClick: ($event) => viewerItem.value = item
                }, [
                  createBaseVNode("img", {
                    src: thumbUrl(item),
                    alt: "",
                    draggable: "false",
                    loading: "lazy",
                    decoding: "async",
                    onError: ($event) => brokenThumbs.value.add(item.id)
                  }, null, 40, _hoisted_28)
                ], 8, _hoisted_27)) : createCommentVNode("", true),
                item.quantity ? (openBlock(), createElementBlock("span", _hoisted_29, toDisplayString(item.quantity) + toDisplayString(item.unit ? " " + item.unit : ""), 1)) : createCommentVNode("", true),
                createBaseVNode("span", _hoisted_30, toDisplayString(item.name), 1),
                byline(item) ? (openBlock(), createElementBlock("span", {
                  key: 2,
                  class: "public-list__by",
                  title: bylineTitle(item)
                }, [
                  createBaseVNode("span", _hoisted_32, toDisplayString(byline(item).name), 1),
                  byline(item).guest ? (openBlock(), createElementBlock("span", _hoisted_33, toDisplayString(unref(guestText)), 1)) : byline(item).app ? (openBlock(), createElementBlock("span", _hoisted_34, toDisplayString(unref(appText)), 1)) : createCommentVNode("", true)
                ], 8, _hoisted_31)) : createCommentVNode("", true),
                getAreaName(item.shopAreaId) ? (openBlock(), createElementBlock("span", _hoisted_35, [
                  getAreaColor(item.shopAreaId) ? (openBlock(), createElementBlock("span", {
                    key: 0,
                    class: "public-list__area-dot",
                    style: normalizeStyle({ backgroundColor: getAreaColor(item.shopAreaId) })
                  }, null, 4)) : createCommentVNode("", true),
                  createTextVNode(" " + toDisplayString(getAreaName(item.shopAreaId)), 1)
                ])) : createCommentVNode("", true)
              ], 2);
            }), 128))
          ])) : createCommentVNode("", true)
        ])) : createCommentVNode("", true),
        viewerItem.value && viewerUrl.value ? (openBlock(), createBlock(ImageViewer, {
          key: 3,
          src: viewerUrl.value,
          name: viewerItem.value.name,
          onClose: _cache[4] || (_cache[4] = ($event) => viewerItem.value = null)
        }, null, 8, ["src", "name"])) : createCommentVNode("", true)
      ]);
    };
  }
});
const PublicListView = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["__scopeId", "data-v-d7d6fc06"]]);
const ANDROID_PACKAGE = "dev.otherworld.shoppinglist";
const APP_WEBSITE = "https://shoppinglist.otherworld.dev/";
function isAndroid(userAgent) {
  return /\bAndroid\b/i.test(userAgent);
}
function openInAppUrl(pageUrl) {
  const url = new URL(pageUrl);
  return `intent://${url.host}${url.pathname}#Intent;scheme=https;package=${ANDROID_PACKAGE};S.browser_fallback_url=${encodeURIComponent(APP_WEBSITE)};end`;
}
const _hoisted_1 = { class: "public-app" };
const _hoisted_2 = ["href"];
const _hoisted_3 = {
  key: 1,
  class: "public-app__loading"
};
const _hoisted_4 = {
  key: 2,
  class: "public-app__password"
};
const _hoisted_5 = { class: "public-app__password-card" };
const _hoisted_6 = ["placeholder"];
const _hoisted_7 = ["disabled"];
const _hoisted_8 = {
  key: 0,
  class: "public-app__password-error"
};
const _hoisted_9 = {
  key: 3,
  class: "public-app__error"
};
const _sfc_main = /* @__PURE__ */ defineComponent({
  __name: "PublicApp",
  setup(__props) {
    const token = loadState("shopping_list", "public_token");
    const loading = ref(true);
    const needsPassword = ref(false);
    const notFound = ref(false);
    const listTitle = ref("");
    const listPermission = ref(Permission.READ);
    const requireGuestName = ref(false);
    const password = ref("");
    const passwordError = ref(false);
    const passwordRef = ref(null);
    const passwordTitle = translate("shopping_list", "Password required");
    const passwordDesc = translate("shopping_list", "This list is password protected.");
    const passwordPlaceholder = translate("shopping_list", "Enter password");
    const unlockText = translate("shopping_list", "Unlock");
    const passwordErrorText = translate("shopping_list", "Incorrect password");
    const notFoundTitle = translate("shopping_list", "Not found");
    const notFoundDesc = translate("shopping_list", "This shared list does not exist or has expired.");
    const showOpenInApp = isAndroid(navigator.userAgent);
    const openInAppHref = openInAppUrl(window.location.href);
    const openInAppText = translate("shopping_list", "Open in the app");
    onMounted(async () => {
      try {
        const response = await publicApi.getList(token);
        const data = response.data.ocs.data;
        if (data.passwordRequired) {
          needsPassword.value = true;
        } else {
          listTitle.value = data.title;
          listPermission.value = data.permission;
          requireGuestName.value = data.requireGuestName === true;
        }
      } catch (e) {
        const err = e;
        if (err.response?.status === 403 && err.response?.data?.ocs?.data?.passwordRequired) {
          needsPassword.value = true;
        } else {
          notFound.value = true;
        }
      } finally {
        loading.value = false;
      }
    });
    async function onSubmitPassword() {
      passwordError.value = false;
      try {
        const response = await publicApi.auth(token, password.value);
        const data = response.data.ocs.data;
        listTitle.value = data.title;
        listPermission.value = data.permission;
        requireGuestName.value = data.requireGuestName === true;
        needsPassword.value = false;
      } catch {
        passwordError.value = true;
        password.value = "";
        passwordRef.value?.focus();
      }
    }
    return (_ctx, _cache) => {
      return openBlock(), createElementBlock("div", _hoisted_1, [
        unref(showOpenInApp) && !loading.value && !notFound.value ? (openBlock(), createElementBlock("a", {
          key: 0,
          href: unref(openInAppHref),
          class: "public-app__open-in-app"
        }, toDisplayString(unref(openInAppText)), 9, _hoisted_2)) : createCommentVNode("", true),
        loading.value ? (openBlock(), createElementBlock("div", _hoisted_3, [
          createVNode(unref(NcLoadingIcon))
        ])) : needsPassword.value ? (openBlock(), createElementBlock("div", _hoisted_4, [
          createBaseVNode("div", _hoisted_5, [
            createBaseVNode("h2", null, toDisplayString(unref(passwordTitle)), 1),
            createBaseVNode("p", null, toDisplayString(unref(passwordDesc)), 1),
            createBaseVNode("form", {
              onSubmit: withModifiers(onSubmitPassword, ["prevent"])
            }, [
              withDirectives(createBaseVNode("input", {
                ref_key: "passwordRef",
                ref: passwordRef,
                "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => password.value = $event),
                type: "password",
                placeholder: unref(passwordPlaceholder),
                class: "public-app__password-input",
                autofocus: ""
              }, null, 8, _hoisted_6), [
                [vModelText, password.value]
              ]),
              createBaseVNode("button", {
                type: "submit",
                class: "public-app__password-btn",
                disabled: !password.value
              }, toDisplayString(unref(unlockText)), 9, _hoisted_7),
              passwordError.value ? (openBlock(), createElementBlock("p", _hoisted_8, toDisplayString(unref(passwordErrorText)), 1)) : createCommentVNode("", true)
            ], 32)
          ])
        ])) : notFound.value ? (openBlock(), createElementBlock("div", _hoisted_9, [
          createBaseVNode("h2", null, toDisplayString(unref(notFoundTitle)), 1),
          createBaseVNode("p", null, toDisplayString(unref(notFoundDesc)), 1)
        ])) : (openBlock(), createBlock(PublicListView, {
          key: 4,
          token: unref(token),
          title: listTitle.value,
          permission: listPermission.value,
          "require-guest-name": requireGuestName.value
        }, null, 8, ["token", "title", "permission", "require-guest-name"]))
      ]);
    };
  }
});
const PublicApp = /* @__PURE__ */ _export_sfc(_sfc_main, [["__scopeId", "data-v-d1c15bfb"]]);
const pinia = createPinia();
pinia.use(offlinePersistPlugin);
const app = createApp(PublicApp);
app.use(pinia);
app.mount("#shopping_list_public");
//# sourceMappingURL=shopping_list-public.mjs.map
