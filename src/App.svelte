<script>
  import { onMount } from "svelte";
  import BarSpinner from "./BarSpinner.svelte";
  import GpuTable from "./GpuTable.svelte";

  export let staticPrices = false;

  const REFRESH_INTERVAL_MS = (staticPrices ? 300 : 30) * 1000;
  const IN_STOCK = 1;
  const sek = new Intl.NumberFormat("sv-SE", { maximumFractionDigits: 2 });

  let cards = [];
  let lastUpdated = "";
  let unavailableShops = "";
  let loading = false;
  let failed = false;

  $: inStock = cards.filter(card => card.status <= IN_STOCK).length;
  $: incoming = cards.length - inStock;

  // Cards::sorted() puts the cheapest in-stock offer first.
  $: title = inStock
    ? `${sek.format(cards[0].price)} kr – ${cards[0].name}`
    : "RTX 5090";

  async function fetchPrices() {
    const response = staticPrices
      ? await fetch("cards.json", { cache: "no-cache" })
      : await fetch("php/cards.php");

    if (!response.ok) {
      throw new Error(response.statusText);
    }

    const data = await response.json();
    if (staticPrices) {
      // Pages sets Last-Modified at deployment. Show when the scraper ran.
      return {
        offers: data.cards,
        updated: new Date(data.updated * 1000),
        unavailable: data.unavailable.join(", "),
      };
    }

    return {
      offers: data,
      updated: new Date(response.headers.get("Last-Modified") || Date.now()),
      unavailable: response.headers.get("X-Unavailable-Shops"),
    };
  }

  async function refresh() {
    if (loading) {
      return;
    }

    loading = true;

    try {
      const { offers, updated, unavailable } = await fetchPrices();
      if (!Array.isArray(offers)) {
        throw new Error("Invalid price list");
      }

      cards = offers;
      lastUpdated = updated.toLocaleTimeString("sv-SE");
      unavailableShops = unavailable;
      failed = false;
    } catch (error) {
      // Keep the last successful list visible until a refresh succeeds.
      console.error("Could not load prices", error);
      failed = true;
    } finally {
      loading = false;
    }
  }

  onMount(() => {
    refresh();

    const timer = setInterval(refresh, REFRESH_INTERVAL_MS);
    return () => clearInterval(timer);
  });
</script>

<svelte:head>
  <title>{title}</title>
</svelte:head>

<header>
  <div class="summary">
    <h1>RTX 5090</h1>

    <div class="counts">
      <strong>{inStock} in stock</strong>
      <strong class="incoming">{incoming} incoming</strong>
    </div>

    <div class="refresh">
      {#if !failed && unavailableShops}
        <span class="warning" role="status" tabindex="0">
          <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 3 22 21H2Z" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
            <path d="M12 9v5m0 3v.5" stroke="var(--panel)" stroke-width="2" stroke-linecap="round" />
          </svg>
          <span role="tooltip">Couldn’t reach {unavailableShops}.</span>
        </span>
      {/if}

      <button
        on:click={refresh}
        disabled={loading}
        title="Refresh prices"
        aria-label="Refresh prices"
      >
        {#if loading}
          <BarSpinner />
        {:else}
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 11a8 8 0 1 0-2 6M20 4v7h-7" />
          </svg>
          {lastUpdated || "Retry"}
        {/if}
      </button>
    </div>
  </div>
</header>

<main>
  {#if failed}
    <p role="alert">
      Couldn’t refresh prices.{lastUpdated ? " Showing the last update." : ""}
    </p>
  {/if}

  {#if cards.length}
    <GpuTable {cards} {sek} />
  {:else if !failed}
    <p>{loading ? "Checking prices…" : "No RTX 5090 offers available."}</p>
  {/if}
</main>

<style>
  header {
    background: var(--panel);
    border-bottom: 1px solid var(--border);
  }

  .summary, main {
    width: min(860px, 100% - 40px);
    margin: auto;
  }

  .summary, .counts, .refresh {
    display: flex;
    align-items: center;
  }

  .summary {
    min-height: 66px;
    padding: 14px 0;
    gap: 24px;
  }

  h1 {
    margin: 0;
    font: 750 22px/1.35 system-ui, sans-serif;
    letter-spacing: -0.7px;
  }

  h1::before {
    content: "";
    display: inline-block;
    width: 5px;
    height: 0.76em;
    margin: 0 10px 0 2px;
    background: var(--accent);
    transform: skew(-15deg);
  }

  .counts {
    gap: 16px;
    color: var(--stock);
    font-size: 14px;
  }

  .counts strong {
    font-weight: 600;
  }

  .counts strong::before {
    content: "";
    display: inline-block;
    width: 6px;
    height: 6px;
    margin: 0 7px 2px 0;
    border-radius: 50%;
    background: currentColor;
  }

  .incoming {
    color: var(--incoming);
  }

  .refresh {
    position: relative;
    margin-left: auto;
    gap: 8px;
  }

  .warning {
    display: flex;
    align-items: center;
    align-self: stretch;
    color: #f0c683;
    cursor: help;
  }

  [role="tooltip"] {
    position: absolute;
    z-index: 1;
    top: 100%;
    right: 0;
    width: max-content;
    max-width: min(300px, 100vw - 24px);
    padding: 6px 10px;
    border: 1px solid var(--button);
    border-radius: 5px;
    background: var(--raised);
    color: var(--text);
    font-size: 0.875rem;
    opacity: 0;
    pointer-events: none;
  }

  .warning:hover [role="tooltip"], .warning:focus [role="tooltip"] {
    opacity: 1;
    pointer-events: auto;
  }

  button {
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--button);
    border-radius: 8px;
    background: var(--button);
    color: inherit;
    font: 14px/1.4 var(--numbers);
    width: calc(8ch + 44px);
    height: 34px;
    cursor: pointer;
  }

  button svg {
    margin-right: 7px;
  }

  button:hover {
    color: var(--accent);
  }

  main {
    margin-block: 20px;
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 8px;
    overflow: hidden;
  }

  p {
    text-align: center;
    padding: 1rem;
  }

  [role="alert"] {
    color: #ffa599;
  }

  @media (max-width: 760px) {
    .summary, main {
      width: calc(100% - 24px);
    }

    .summary {
      gap: 12px;
    }
  }

  @media (max-width: 660px) {
    .counts {
      gap: 10px;
      font-size: 13px;
    }

    main {
      margin-block: 12px;
    }
  }

  @media (max-width: 540px) {
    .summary, main {
      width: calc(100% - 16px);
    }

    .summary {
      flex-wrap: wrap;
      gap: 8px;
      padding: 10px 2px;
    }

    .counts {
      order: 1;
      width: 100%;
      min-height: 27px;
    }
  }

  @media (max-width: 540px), (pointer: coarse) {
    button {
      min-height: 44px;
    }
  }
</style>
