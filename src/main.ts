import App from "./App.svelte";

declare const STATIC_PRICES: boolean;

const app = new App({
  target: document.body,
  props: { staticPrices: STATIC_PRICES },
});

export default app;
