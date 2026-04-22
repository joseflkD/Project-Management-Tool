import { computed, mergeProps, unref, toValue, reactive, getCurrentInstance, onServerPrefetch, ref, shallowRef, nextTick, toRef, defineComponent, createElementBlock, provide, cloneVNode, h, useSSRContext } from 'vue';
import { ssrRenderAttrs, ssrInterpolate, ssrRenderList, ssrRenderStyle, ssrRenderAttr, ssrRenderClass } from 'vue/server-renderer';
import { d as useRuntimeConfig, f as fetchDefaults, u as useNuxtApp, b as asyncDataDefaults, c as createError } from './server.mjs';
import { u as useAuth, a as useCookie, b as useRequestFetch } from './useAuth-CaVVXvmH.mjs';
import { z as hash } from '../_/nitro.mjs';
import { isPlainObject } from '@vue/shared';
import '../routes/renderer.mjs';
import 'vue-bundle-renderer/runtime';
import 'unhead/server';
import 'devalue';
import 'unhead/utils';
import 'vue-router';
import 'node:http';
import 'node:https';
import 'node:events';
import 'node:buffer';
import 'node:fs';
import 'node:path';
import 'node:crypto';
import 'node:url';

//#region src/index.ts
const DEBOUNCE_DEFAULTS = { trailing: true };
/**
Debounce functions
@param fn - Promise-returning/async function to debounce.
@param wait - Milliseconds to wait before calling `fn`. Default value is 25ms
@returns A function that delays calling `fn` until after `wait` milliseconds have elapsed since the last time it was called.
@example
```
import { debounce } from 'perfect-debounce';
const expensiveCall = async input => input;
const debouncedFn = debounce(expensiveCall, 200);
for (const number of [1, 2, 3]) {
console.log(await debouncedFn(number));
}
//=> 1
//=> 2
//=> 3
```
*/
function debounce(fn, wait = 25, options = {}) {
	options = {
		...DEBOUNCE_DEFAULTS,
		...options
	};
	if (!Number.isFinite(wait)) throw new TypeError("Expected `wait` to be a finite number");
	let leadingValue;
	let timeout;
	let resolveList = [];
	let currentPromise;
	let trailingArgs;
	const applyFn = (_this, args) => {
		currentPromise = _applyPromised(fn, _this, args);
		currentPromise.finally(() => {
			currentPromise = null;
			if (options.trailing && trailingArgs && !timeout) {
				const promise = applyFn(_this, trailingArgs);
				trailingArgs = null;
				return promise;
			}
		});
		return currentPromise;
	};
	const debounced = function(...args) {
		if (options.trailing) trailingArgs = args;
		if (currentPromise) return currentPromise;
		return new Promise((resolve) => {
			const shouldCallNow = !timeout && options.leading;
			clearTimeout(timeout);
			timeout = setTimeout(() => {
				timeout = null;
				const promise = options.leading ? leadingValue : applyFn(this, args);
				trailingArgs = null;
				for (const _resolve of resolveList) _resolve(promise);
				resolveList = [];
			}, wait);
			if (shouldCallNow) {
				leadingValue = applyFn(this, args);
				resolve(leadingValue);
			} else resolveList.push(resolve);
		});
	};
	const _clearTimeout = (timer) => {
		if (timer) {
			clearTimeout(timer);
			timeout = null;
		}
	};
	debounced.isPending = () => !!timeout;
	debounced.cancel = () => {
		_clearTimeout(timeout);
		resolveList = [];
		trailingArgs = null;
	};
	debounced.flush = () => {
		_clearTimeout(timeout);
		if (!trailingArgs || currentPromise) return;
		const args = trailingArgs;
		trailingArgs = null;
		return applyFn(this, args);
	};
	return debounced;
}
async function _applyPromised(fn, _this, args) {
	return await fn.apply(_this, args);
}

defineComponent({
  name: "ServerPlaceholder",
  render() {
    return createElementBlock("div");
  }
});
const clientOnlySymbol = /* @__PURE__ */ Symbol.for("nuxt:client-only");
defineComponent({
  name: "ClientOnly",
  inheritAttrs: false,
  props: ["fallback", "placeholder", "placeholderTag", "fallbackTag"],
  ...false,
  setup(props, { slots, attrs }) {
    const mounted = shallowRef(false);
    const vm = getCurrentInstance();
    if (vm) {
      vm._nuxtClientOnly = true;
    }
    provide(clientOnlySymbol, true);
    return () => {
      if (mounted.value) {
        const vnodes = slots.default?.();
        if (vnodes && vnodes.length === 1) {
          return [cloneVNode(vnodes[0], attrs)];
        }
        return vnodes;
      }
      const slot = slots.fallback || slots.placeholder;
      if (slot) {
        return h(slot);
      }
      const fallbackStr = props.fallback || props.placeholder || "";
      const fallbackTag = props.fallbackTag || props.placeholderTag || "span";
      return createElementBlock(fallbackTag, attrs, fallbackStr);
    };
  }
});
const isDefer = (dedupe) => dedupe === "defer" || dedupe === false;
function useAsyncData(...args) {
  const autoKey = typeof args[args.length - 1] === "string" ? args.pop() : void 0;
  if (_isAutoKeyNeeded(args[0], args[1])) {
    args.unshift(autoKey);
  }
  let [_key, _handler, options = {}] = args;
  const key = computed(() => toValue(_key));
  if (typeof key.value !== "string") {
    throw new TypeError("[nuxt] [useAsyncData] key must be a string.");
  }
  if (typeof _handler !== "function") {
    throw new TypeError("[nuxt] [useAsyncData] handler must be a function.");
  }
  const nuxtApp = useNuxtApp();
  options.server ??= true;
  options.default ??= getDefault;
  options.getCachedData ??= getDefaultCachedData;
  options.lazy ??= false;
  options.immediate ??= true;
  options.deep ??= asyncDataDefaults.deep;
  options.dedupe ??= "cancel";
  options._functionName || "useAsyncData";
  nuxtApp._asyncData[key.value];
  function createInitialFetch() {
    const initialFetchOptions = { cause: "initial", dedupe: options.dedupe };
    if (!nuxtApp._asyncData[key.value]?._init) {
      initialFetchOptions.cachedData = options.getCachedData(key.value, nuxtApp, { cause: "initial" });
      nuxtApp._asyncData[key.value] = createAsyncData(nuxtApp, key.value, _handler, options, initialFetchOptions.cachedData);
    }
    return () => nuxtApp._asyncData[key.value].execute(initialFetchOptions);
  }
  const initialFetch = createInitialFetch();
  const asyncData = nuxtApp._asyncData[key.value];
  asyncData._deps++;
  const fetchOnServer = options.server !== false && nuxtApp.payload.serverRendered;
  if (fetchOnServer && options.immediate) {
    const promise = initialFetch();
    if (getCurrentInstance()) {
      onServerPrefetch(() => promise);
    } else {
      nuxtApp.hook("app:created", async () => {
        await promise;
      });
    }
  }
  const asyncReturn = {
    data: writableComputedRef(() => nuxtApp._asyncData[key.value]?.data),
    pending: writableComputedRef(() => nuxtApp._asyncData[key.value]?.pending),
    status: writableComputedRef(() => nuxtApp._asyncData[key.value]?.status),
    error: writableComputedRef(() => nuxtApp._asyncData[key.value]?.error),
    refresh: (...args2) => {
      if (!nuxtApp._asyncData[key.value]?._init) {
        const initialFetch2 = createInitialFetch();
        return initialFetch2();
      }
      return nuxtApp._asyncData[key.value].execute(...args2);
    },
    execute: (...args2) => asyncReturn.refresh(...args2),
    clear: () => {
      const entry = nuxtApp._asyncData[key.value];
      if (entry?._abortController) {
        try {
          entry._abortController.abort(new DOMException("AsyncData aborted by user.", "AbortError"));
        } finally {
          entry._abortController = void 0;
        }
      }
      clearNuxtDataByKey(nuxtApp, key.value);
    }
  };
  const asyncDataPromise = Promise.resolve(nuxtApp._asyncDataPromises[key.value]).then(() => asyncReturn);
  Object.assign(asyncDataPromise, asyncReturn);
  Object.defineProperties(asyncDataPromise, {
    then: { enumerable: true, value: asyncDataPromise.then.bind(asyncDataPromise) },
    catch: { enumerable: true, value: asyncDataPromise.catch.bind(asyncDataPromise) },
    finally: { enumerable: true, value: asyncDataPromise.finally.bind(asyncDataPromise) }
  });
  return asyncDataPromise;
}
function writableComputedRef(getter) {
  return computed({
    get() {
      return getter()?.value;
    },
    set(value) {
      const ref2 = getter();
      if (ref2) {
        ref2.value = value;
      }
    }
  });
}
function _isAutoKeyNeeded(keyOrFetcher, fetcher) {
  if (typeof keyOrFetcher === "string") {
    return false;
  }
  if (typeof keyOrFetcher === "object" && keyOrFetcher !== null) {
    return false;
  }
  if (typeof keyOrFetcher === "function" && typeof fetcher === "function") {
    return false;
  }
  return true;
}
function clearNuxtDataByKey(nuxtApp, key) {
  if (key in nuxtApp.payload.data) {
    nuxtApp.payload.data[key] = void 0;
  }
  if (key in nuxtApp.payload._errors) {
    nuxtApp.payload._errors[key] = asyncDataDefaults.errorValue;
  }
  if (nuxtApp._asyncData[key]) {
    nuxtApp._asyncData[key].data.value = unref(nuxtApp._asyncData[key]._default());
    nuxtApp._asyncData[key].error.value = asyncDataDefaults.errorValue;
    nuxtApp._asyncData[key].status.value = "idle";
  }
  if (key in nuxtApp._asyncDataPromises) {
    nuxtApp._asyncDataPromises[key] = void 0;
  }
}
function pick(obj, keys) {
  const newObj = {};
  for (const key of keys) {
    newObj[key] = obj[key];
  }
  return newObj;
}
function createAsyncData(nuxtApp, key, _handler, options, initialCachedData) {
  nuxtApp.payload._errors[key] ??= asyncDataDefaults.errorValue;
  const hasCustomGetCachedData = options.getCachedData !== getDefaultCachedData;
  const handler = _handler ;
  const _ref = options.deep ? ref : shallowRef;
  const hasCachedData = initialCachedData != null;
  const unsubRefreshAsyncData = nuxtApp.hook("app:data:refresh", async (keys) => {
    if (!keys || keys.includes(key)) {
      await asyncData.execute({ cause: "refresh:hook" });
    }
  });
  const asyncData = {
    data: _ref(hasCachedData ? initialCachedData : options.default()),
    pending: computed(() => asyncData.status.value === "pending"),
    error: toRef(nuxtApp.payload._errors, key),
    status: shallowRef("idle"),
    execute: (...args) => {
      const [_opts, newValue = void 0] = args;
      const opts = _opts && newValue === void 0 && typeof _opts === "object" ? _opts : {};
      if (nuxtApp._asyncDataPromises[key]) {
        if (isDefer(opts.dedupe ?? options.dedupe)) {
          return nuxtApp._asyncDataPromises[key];
        }
      }
      {
        const cachedData = "cachedData" in opts ? opts.cachedData : options.getCachedData(key, nuxtApp, { cause: opts.cause ?? "refresh:manual" });
        if (cachedData != null) {
          nuxtApp.payload.data[key] = asyncData.data.value = cachedData;
          asyncData.error.value = asyncDataDefaults.errorValue;
          asyncData.status.value = "success";
          return Promise.resolve(cachedData);
        }
      }
      if (asyncData._abortController) {
        asyncData._abortController.abort(new DOMException("AsyncData request cancelled by deduplication", "AbortError"));
      }
      asyncData._abortController = new AbortController();
      asyncData.status.value = "pending";
      const cleanupController = new AbortController();
      const promise = new Promise(
        (resolve, reject) => {
          try {
            const timeout = opts.timeout ?? options.timeout;
            const mergedSignal = mergeAbortSignals([asyncData._abortController?.signal, opts?.signal], cleanupController.signal, timeout);
            if (mergedSignal.aborted) {
              const reason = mergedSignal.reason;
              reject(reason instanceof Error ? reason : new DOMException(String(reason ?? "Aborted"), "AbortError"));
              return;
            }
            mergedSignal.addEventListener("abort", () => {
              const reason = mergedSignal.reason;
              reject(reason instanceof Error ? reason : new DOMException(String(reason ?? "Aborted"), "AbortError"));
            }, { once: true, signal: cleanupController.signal });
            return Promise.resolve(handler(nuxtApp, { signal: mergedSignal })).then(resolve, reject);
          } catch (err) {
            reject(err);
          }
        }
      ).then(async (_result) => {
        let result = _result;
        if (options.transform) {
          result = await options.transform(_result);
        }
        if (options.pick) {
          result = pick(result, options.pick);
        }
        nuxtApp.payload.data[key] = result;
        asyncData.data.value = result;
        asyncData.error.value = asyncDataDefaults.errorValue;
        asyncData.status.value = "success";
      }).catch((error) => {
        if (nuxtApp._asyncDataPromises[key] && nuxtApp._asyncDataPromises[key] !== promise) {
          return nuxtApp._asyncDataPromises[key];
        }
        if (asyncData._abortController?.signal.aborted) {
          return nuxtApp._asyncDataPromises[key];
        }
        if (typeof DOMException !== "undefined" && error instanceof DOMException && error.name === "AbortError") {
          asyncData.status.value = "idle";
          return nuxtApp._asyncDataPromises[key];
        }
        asyncData.error.value = createError(error);
        asyncData.data.value = unref(options.default());
        asyncData.status.value = "error";
      }).finally(() => {
        cleanupController.abort();
        delete nuxtApp._asyncDataPromises[key];
      });
      nuxtApp._asyncDataPromises[key] = promise;
      return nuxtApp._asyncDataPromises[key];
    },
    _execute: debounce((...args) => asyncData.execute(...args), 0, { leading: true }),
    _default: options.default,
    _deps: 0,
    _init: true,
    _hash: void 0,
    _off: () => {
      unsubRefreshAsyncData();
      if (nuxtApp._asyncData[key]?._init) {
        nuxtApp._asyncData[key]._init = false;
      }
      if (!hasCustomGetCachedData) {
        nextTick(() => {
          if (!nuxtApp._asyncData[key]?._init) {
            clearNuxtDataByKey(nuxtApp, key);
            asyncData.execute = () => Promise.resolve();
            asyncData.data.value = asyncDataDefaults.value;
          }
        });
      }
    }
  };
  return asyncData;
}
const getDefault = () => asyncDataDefaults.value;
const getDefaultCachedData = (key, nuxtApp, ctx) => {
  if (nuxtApp.isHydrating) {
    return nuxtApp.payload.data[key];
  }
  if (ctx.cause !== "refresh:manual" && ctx.cause !== "refresh:hook") {
    return nuxtApp.static.data[key];
  }
};
function mergeAbortSignals(signals, cleanupSignal, timeout) {
  const list = signals.filter((s) => !!s);
  if (typeof timeout === "number" && timeout >= 0) {
    const timeoutSignal = AbortSignal.timeout?.(timeout);
    if (timeoutSignal) {
      list.push(timeoutSignal);
    }
  }
  if (AbortSignal.any) {
    return AbortSignal.any(list);
  }
  const controller = new AbortController();
  for (const sig of list) {
    if (sig.aborted) {
      const reason = sig.reason ?? new DOMException("Aborted", "AbortError");
      try {
        controller.abort(reason);
      } catch {
        controller.abort();
      }
      return controller.signal;
    }
  }
  const onAbort = () => {
    const abortedSignal = list.find((s) => s.aborted);
    const reason = abortedSignal?.reason ?? new DOMException("Aborted", "AbortError");
    try {
      controller.abort(reason);
    } catch {
      controller.abort();
    }
  };
  for (const sig of list) {
    sig.addEventListener?.("abort", onAbort, { once: true, signal: cleanupSignal });
  }
  return controller.signal;
}
function useFetch(request, arg1, arg2) {
  const [opts = {}, autoKey] = typeof arg1 === "string" ? [{}, arg1] : [arg1, arg2];
  const _request = computed(() => toValue(request));
  const key = computed(() => toValue(opts.key) || "$f" + hash([autoKey, typeof _request.value === "string" ? _request.value : "", ...generateOptionSegments(opts)]));
  if (!opts.baseURL && typeof _request.value === "string" && (_request.value[0] === "/" && _request.value[1] === "/")) {
    throw new Error('[nuxt] [useFetch] the request URL must not start with "//".');
  }
  const {
    server,
    lazy,
    default: defaultFn,
    transform,
    pick: pick2,
    watch: watchSources,
    immediate,
    getCachedData,
    deep,
    dedupe,
    timeout,
    ...fetchOptions
  } = opts;
  const _fetchOptions = reactive({
    ...fetchDefaults,
    ...fetchOptions,
    cache: typeof opts.cache === "boolean" ? void 0 : opts.cache
  });
  const _asyncDataOptions = {
    server,
    lazy,
    default: defaultFn,
    transform,
    pick: pick2,
    immediate,
    getCachedData,
    deep,
    dedupe,
    timeout,
    watch: watchSources === false ? [] : [...watchSources || [], _fetchOptions]
  };
  const asyncData = useAsyncData(watchSources === false ? key.value : key, (_, { signal }) => {
    let _$fetch = opts.$fetch || globalThis.$fetch;
    if (!opts.$fetch) {
      const isLocalFetch = typeof _request.value === "string" && _request.value[0] === "/" && (!toValue(opts.baseURL) || toValue(opts.baseURL)[0] === "/");
      if (isLocalFetch) {
        _$fetch = useRequestFetch();
      }
    }
    return _$fetch(_request.value, { signal, ..._fetchOptions });
  }, _asyncDataOptions);
  return asyncData;
}
function generateOptionSegments(opts) {
  const segments = [
    toValue(opts.method)?.toUpperCase() || "GET",
    toValue(opts.baseURL)
  ];
  for (const _obj of [opts.query || opts.params]) {
    const obj = toValue(_obj);
    if (!obj) {
      continue;
    }
    const unwrapped = {};
    for (const [key, value] of Object.entries(obj)) {
      unwrapped[toValue(key)] = toValue(value);
    }
    segments.push(unwrapped);
  }
  if (opts.body) {
    const value = toValue(opts.body);
    if (!value) {
      segments.push(hash(value));
    } else if (value instanceof ArrayBuffer) {
      segments.push(hash(Object.fromEntries([...new Uint8Array(value).entries()].map(([k, v]) => [k, v.toString()]))));
    } else if (value instanceof FormData) {
      const obj = {};
      for (const entry of value.entries()) {
        const [key, val] = entry;
        obj[key] = val instanceof File ? val.name : val;
      }
      segments.push(hash(obj));
    } else if (isPlainObject(value)) {
      segments.push(hash(reactive(value)));
    } else {
      try {
        segments.push(hash(value));
      } catch {
        console.warn("[useFetch] Failed to hash body", value);
      }
    }
  }
  return segments;
}
function useApiHeaders() {
  const token = useCookie("sanctum_token");
  return computed(() => ({
    Accept: "application/json",
    "Content-Type": "application/json",
    ...token.value ? { Authorization: `Bearer ${token.value}` } : {}
  }));
}
const maxX = 100;
const maxY = 50;
const _sfc_main = {
  __name: "dashboard",
  __ssrInlineRender: true,
  setup(__props) {
    const { user } = useAuth();
    const { data: stats, pending: statsPending } = useFetch(
      "/api/dashboard/stats",
      { baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders() },
      "$I9mCsndQc5"
      /* nuxt-injected */
    );
    const { data: activity } = useFetch(
      "/api/dashboard/activity",
      { baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders() },
      "$tkLigigXeN"
      /* nuxt-injected */
    );
    const { data: tasksData } = useFetch(
      "/api/tasks/my",
      { baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders() },
      "$QYT0Oe1b8R"
      /* nuxt-injected */
    );
    const greeting = computed(() => {
      const hour = (/* @__PURE__ */ new Date()).getHours();
      if (hour >= 5 && hour < 12) return "Good Morning";
      if (hour >= 12 && hour < 17) return "Good Afternoon";
      if (hour >= 17 && hour < 21) return "Good Evening";
      return "Good Night";
    });
    const userName = computed(() => user.value?.name?.split(" ")[0] || "there");
    const burnDownData = [
      { day: 1, value: 42 },
      { day: 2, value: 36 },
      { day: 3, value: 30 },
      { day: 4, value: 25 },
      { day: 5, value: 20 },
      { day: 6, value: 12 },
      { day: 7, value: 8 },
      { day: 8, value: 4 },
      { day: 9, value: 2 },
      { day: 10, value: 0 }
    ];
    const stepX = maxX / (burnDownData.length - 1);
    const chartPath = computed(() => {
      let path = `M0 ${maxY - burnDownData[0].value}`;
      for (let i = 1; i < burnDownData.length; i++) {
        path += ` L${stepX * i} ${maxY - burnDownData[i].value}`;
      }
      return path;
    });
    const idealPath = computed(() => {
      return `M0 ${maxY - burnDownData[0].value} L${maxX} ${maxY - burnDownData[burnDownData.length - 1].value}`;
    });
    const kanbanColumns = computed(() => {
      const tasks = tasksData.value || [];
      const cols = [
        { column: "To Do", key: "todo", color: "text-text-secondary" },
        { column: "In Progress", key: "in_progress", color: "text-primary" },
        { column: "Review", key: "review", color: "text-yellow-500" }
      ];
      return cols.map((col) => ({
        ...col,
        tasks: tasks.filter((t) => t.status === col.key),
        count: tasks.filter((t) => t.status === col.key).length
      }));
    });
    const feedData = computed(() => activity.value || [
      { avatar: null, name: null, action: "Connect to API to see live activity.", time: "now", icon: "info", iconColor: "text-blue-400" }
    ]);
    const kpiCards = computed(() => [
      { label: "Sprint Velocity", value: stats.value?.velocity ?? "–", unit: "pts", change: stats.value?.velocity_change ?? null, icon: "speed", color: "#0bda5e" },
      { label: "Open Bugs", value: stats.value?.open_bugs ?? "–", sub: stats.value?.critical_bugs ? `${stats.value.critical_bugs} Critical` : "–", icon: "bug_report", color: "#ef4444" },
      { label: "Active Projects", value: stats.value?.active_projects ?? "–", sub: "All on track", icon: "rocket_launch", color: "#60a5fa" }
    ]);
    const deadlinesData = computed(() => stats.value?.deadlines || [
      { title: "Beta Release", date: "Mar 24, 2026", priority: "HIGH", color: "red" },
      { title: "Client Demo", date: "Feb 26, 2026", priority: "MED", color: "yellow" },
      { title: "Design Review", date: "Jan 28, 2026", priority: "LOW", color: "blue" }
    ]);
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "p-6 lg:px-10 space-y-8" }, _attrs))}><div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4"><div><h1 class="text-3xl font-bold text-white tracking-tight">${ssrInterpolate(unref(greeting))}, ${ssrInterpolate(unref(userName))}</h1><p class="text-text-secondary mt-1">Here is the latest update on your active sprints.</p></div><button class="flex items-center gap-2 px-4 py-2.5 bg-primary hover:bg-primary/90 text-white text-sm font-semibold rounded-lg shadow-lg shadow-primary/20 transition-all active:scale-95"><span class="material-symbols-outlined text-[18px]">add</span> Create New Task </button></div><div class="grid grid-cols-1 md:grid-cols-3 gap-4"><!--[-->`);
      ssrRenderList(unref(kpiCards), (card) => {
        _push(`<div class="bg-card-dark rounded-xl p-5 border border-border-dark flex flex-col gap-1 relative overflow-hidden group"><div class="absolute right-0 top-0 p-4 opacity-40 group-hover:opacity-20 transition-opacity"><span class="material-symbols-outlined text-7xl!" style="${ssrRenderStyle({ color: card.color })}">${ssrInterpolate(card.icon)}</span></div><p class="text-text-secondary text-sm font-medium">${ssrInterpolate(card.label)}</p><div class="flex items-end gap-3 mt-1"><p class="text-white text-3xl font-bold">${ssrInterpolate(card.value)}${ssrInterpolate(card.unit ? " " + card.unit : "")}</p>`);
        if (card.change) {
          _push(`<span class="flex items-center text-xs font-semibold px-2 py-1 rounded-md mb-1" style="${ssrRenderStyle({ color: card.color, background: card.color + "1a" })}"><span class="material-symbols-outlined text-[14px] mr-1">trending_up</span>+${ssrInterpolate(card.change)}% </span>`);
        } else if (card.sub) {
          _push(`<span class="text-sm font-medium mb-1" style="${ssrRenderStyle({ color: card.color })}">${ssrInterpolate(card.sub)}</span>`);
        } else {
          _push(`<!---->`);
        }
        _push(`</div></div>`);
      });
      _push(`<!--]--></div><div class="grid grid-cols-1 md:grid-cols-2 gap-4"><div class="bg-card-dark rounded-xl border border-border-dark p-6 flex flex-col justify-between"><div class="flex justify-between items-start mb-4"><div><h3 class="text-white font-semibold text-lg">Sprint Burn-down</h3><p class="text-text-secondary text-sm">85% Completed</p></div><button class="text-text-secondary hover:text-white"><span class="material-symbols-outlined">more_horiz</span></button></div><div class="relative h-48 w-full mt-2"><svg class="w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 100 50"><line stroke="#292e38" stroke-width="0.5" x1="0" x2="100" y1="0" y2="0"></line><line stroke="#292e38" stroke-width="0.5" x1="0" x2="100" y1="25" y2="25"></line><line stroke="#292e38" stroke-width="0.5" x1="0" x2="100" y1="50" y2="50"></line><path${ssrRenderAttr("d", unref(idealPath))} fill="none" stroke="#9da6b8" stroke-dasharray="2,2" stroke-width="1"></path><path${ssrRenderAttr("d", unref(chartPath))} fill="none" stroke="#306ee8" stroke-linecap="round" stroke-width="2"></path><defs><linearGradient id="chartGradient" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#306ee8" stop-opacity="0.2"></stop><stop offset="100%" stop-color="#306ee8" stop-opacity="0"></stop></linearGradient></defs><path${ssrRenderAttr("d", unref(chartPath) + " L100 50 L0 50 Z")} fill="url(#chartGradient)"></path></svg></div><div class="flex justify-between text-xs text-text-secondary font-medium mt-4 pt-4 border-t border-border-dark"><!--[-->`);
      ssrRenderList(burnDownData, (point) => {
        _push(`<span>Day ${ssrInterpolate(point.day)}</span>`);
      });
      _push(`<!--]--></div></div><div class="bg-card-dark rounded-xl border border-border-dark p-6"><div class="flex justify-between items-start mb-6"><div><h3 class="text-white font-semibold text-lg">Task Distribution</h3><p class="text-text-secondary text-sm">${ssrInterpolate(unref(stats)?.total_tasks ?? 24)} Active Tasks</p></div><button class="text-text-secondary hover:text-white"><span class="material-symbols-outlined">filter_list</span></button></div><div class="space-y-5"><!--[-->`);
      ssrRenderList([
        { label: "To Do", pct: unref(stats)?.todo_pct ?? 35, count: unref(stats)?.todo ?? 8, color: "bg-blue-300" },
        { label: "In Prog", pct: unref(stats)?.prog_pct ?? 55, count: unref(stats)?.in_progress ?? 12, color: "bg-primary" },
        { label: "Review", pct: unref(stats)?.rev_pct ?? 15, count: unref(stats)?.review ?? 3, color: "bg-yellow-500" },
        { label: "Done", pct: unref(stats)?.done_pct ?? 45, count: unref(stats)?.done ?? 14, color: "bg-green-500" }
      ], (item) => {
        _push(`<div class="grid grid-cols-[80px_1fr_40px] items-center gap-4"><span class="text-sm font-medium text-text-secondary">${ssrInterpolate(item.label)}</span><div class="h-2.5 w-full bg-[#292e38] rounded-full overflow-hidden"><div class="${ssrRenderClass(["h-full rounded-full", item.color])}" style="${ssrRenderStyle({ width: item.pct + "%" })}"></div></div><span class="text-sm font-bold text-white text-right">${ssrInterpolate(item.count)}</span></div>`);
      });
      _push(`<!--]--></div></div></div><div class="grid grid-cols-1 xl:grid-cols-3 gap-6 pb-6"><div class="xl:col-span-2 flex flex-col gap-4"><div class="flex items-center justify-between"><h3 class="text-white text-lg font-bold">My Active Tasks</h3><a class="text-primary text-sm font-semibold hover:underline" href="#">View Board</a></div><div class="grid grid-cols-1 sm:grid-cols-3 gap-4 h-full"><!--[-->`);
      ssrRenderList(unref(kanbanColumns), (column) => {
        _push(`<div class="flex flex-col gap-3"><div class="flex items-center justify-between px-1"><span class="${ssrRenderClass(["text-xs font-bold uppercase tracking-wider", column.color])}">${ssrInterpolate(column.column)}</span><span class="bg-[#292e38] text-white text-xs px-2 py-0.5 rounded-full">${ssrInterpolate(column.count)}</span></div>`);
        if (column.tasks.length === 0) {
          _push(`<div class="p-3 rounded-lg border border-dashed border-border-dark text-center text-text-secondary text-xs py-6"> No tasks </div>`);
        } else {
          _push(`<!---->`);
        }
        _push(`<!--[-->`);
        ssrRenderList(column.tasks, (task) => {
          _push(`<div class="${ssrRenderClass([
            "p-3 rounded-lg shadow-sm transition-colors cursor-pointer group",
            column.key === "in_progress" ? "bg-[#1e2430] border border-primary/40 relative overflow-hidden" : "bg-card-dark border border-border-dark hover:border-primary/50"
          ])}">`);
          if (column.key === "in_progress") {
            _push(`<div class="absolute left-0 top-0 bottom-0 w-1 bg-primary"></div>`);
          } else {
            _push(`<!---->`);
          }
          _push(`<div class="${ssrRenderClass([column.key === "in_progress" ? "pl-2" : "", "flex justify-between items-start mb-2"])}"><span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-primary/20 text-primary">${ssrInterpolate(task.code)}</span><span class="material-symbols-outlined text-text-secondary text-[16px] opacity-0 group-hover:opacity-100">edit</span></div><p class="${ssrRenderClass(["text-sm font-medium leading-snug mb-3 text-white", column.key === "in_progress" ? "pl-2" : ""])}">${ssrInterpolate(task.title)}</p><div class="${ssrRenderClass([column.key === "in_progress" ? "pl-2" : "", "flex items-center justify-between mt-auto"])}"><div class="flex -space-x-2">`);
          if (task.assignee?.avatar_url) {
            _push(`<div class="size-6 rounded-full bg-cover bg-center border border-card-dark" style="${ssrRenderStyle({ backgroundImage: "url(" + task.assignee.avatar_url + ")" })}"></div>`);
          } else {
            _push(`<div class="size-6 rounded-full bg-[#292e38] border border-card-dark flex items-center justify-center text-[10px] text-text-secondary font-bold">${ssrInterpolate(task.assignee?.name?.[0] ?? "?")}</div>`);
          }
          _push(`</div>`);
          if (task.due_date) {
            _push(`<span class="text-xs font-mono text-text-secondary">${ssrInterpolate(task.due_date)}</span>`);
          } else {
            _push(`<!---->`);
          }
          if (task.comments_count) {
            _push(`<span class="flex items-center gap-1 text-text-secondary text-xs"><span class="material-symbols-outlined text-[14px]">chat_bubble</span>${ssrInterpolate(task.comments_count)}</span>`);
          } else {
            _push(`<!---->`);
          }
          _push(`</div></div>`);
        });
        _push(`<!--]--></div>`);
      });
      _push(`<!--]--></div></div><div class="flex flex-col gap-6"><div class="bg-card-dark border border-border-dark rounded-xl p-5 flex-1"><h3 class="text-white text-base font-bold mb-4">Team Activity</h3><div class="flex flex-col gap-4"><!--[-->`);
      ssrRenderList(unref(feedData), (feed, idx) => {
        _push(`<div class="flex gap-3">`);
        if (feed.avatar) {
          _push(`<div class="size-8 rounded-full bg-cover bg-center shrink-0" style="${ssrRenderStyle({ backgroundImage: "url(" + feed.avatar + ")" })}"></div>`);
        } else {
          _push(`<div class="${ssrRenderClass([feed.iconColor ? feed.iconColor.replace("text-", "bg-").replace("-400", "-500/20") : "", "size-8 flex items-center justify-center rounded-full bg-green-500/20 text-green-500 shrink-0"])}"><span class="${ssrRenderClass([feed.iconColor, "material-symbols-outlined text-sm"])}">${ssrInterpolate(feed.icon)}</span></div>`);
        }
        _push(`<div class="flex flex-col"><p class="text-sm text-text-secondary">`);
        if (feed.name) {
          _push(`<span class="text-white font-medium">${ssrInterpolate(feed.name)}</span>`);
        } else {
          _push(`<!---->`);
        }
        _push(` ${ssrInterpolate(feed.action)} `);
        if (feed.target) {
          _push(`<span class="text-primary cursor-pointer hover:underline">${ssrInterpolate(feed.target)}</span>`);
        } else {
          _push(`<!---->`);
        }
        _push(`</p>`);
        if (feed.message) {
          _push(`<div class="bg-[#111318] p-2 rounded text-xs text-text-secondary italic mt-1 border border-border-dark">${ssrInterpolate(feed.message)}</div>`);
        } else {
          _push(`<!---->`);
        }
        _push(`<p class="text-xs text-text-secondary mt-0.5">${ssrInterpolate(feed.time)}</p></div></div>`);
      });
      _push(`<!--]--></div></div><div class="bg-card-dark border border-border-dark rounded-xl p-5"><div class="flex justify-between items-center mb-4"><h3 class="text-white text-base font-bold">Deadlines</h3><span class="text-xs text-text-secondary">Next 7 days</span></div><div class="flex flex-col gap-3"><!--[-->`);
      ssrRenderList(unref(deadlinesData), (deadline, idx) => {
        _push(`<div class="flex items-center justify-between p-2 hover:bg-[#292e38] rounded-lg transition-colors cursor-pointer group"><div class="flex flex-col"><span class="text-sm font-medium group-hover:text-primary transition-colors text-white">${ssrInterpolate(deadline.title)}</span><span class="text-xs text-text-secondary">${ssrInterpolate(deadline.date)}</span></div><span class="${ssrRenderClass([
          "px-2 py-1 rounded text-[10px] font-bold border",
          deadline.color === "red" ? "bg-red-500/10 text-red-500 border-red-500/20" : deadline.color === "yellow" ? "bg-yellow-500/10 text-yellow-500 border-yellow-500/20" : "bg-blue-400/10 text-blue-400 border-blue-400/20"
        ])}">${ssrInterpolate(deadline.priority)}</span></div>`);
      });
      _push(`<!--]--></div></div></div></div></div>`);
    };
  }
};
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("pages/dashboard.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};

export { _sfc_main as default };
//# sourceMappingURL=dashboard-DAPh2Zcq.mjs.map
