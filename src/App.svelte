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
            <path d="M12 9v5m0 3v.5" stroke="white" stroke-width="2" stroke-linecap="round" />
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
  header, main {
    background: white;
    box-shadow: 0 2px 6px #20304012;
  }

  .summary, main {
    max-width: 860px;
    margin: auto;
  }

  .summary, .counts, .refresh {
    display: flex;
    align-items: center;
    gap: 1rem;
  }

  .summary {
    padding: 12px;
  }

  h1 {
    margin: 0;
    font-size: 1.4rem;
  }

  .counts {
    color: #387631;
  }

  .incoming, .warning {
    color: #956009;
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
    cursor: help;
  }

  [role="tooltip"] {
    position: absolute;
    top: 100%;
    right: 0;
    width: max-content;
    max-width: min(300px, 100vw - 24px);
    padding: 6px 10px;
    border-radius: 5px;
    background: #26394a;
    color: white;
    font-size: 0.875rem;
    opacity: 0;
    pointer-events: none;
  }

  .warning:hover [role="tooltip"], .warning:focus [role="tooltip"] {
    opacity: 1;
    pointer-events: auto;
  }

  button {
    border: 0;
    border-radius: 5px;
    background: #f1f4f6;
    color: inherit;
    font: inherit;
    font-variant-numeric: tabular-nums;
    width: 84px;
    height: 34px;
    cursor: pointer;
  }

  main {
    margin-block: 20px;
    border-radius: 6px;
  }

  p {
    text-align: center;
    padding: 1rem;
  }

  [role="alert"] {
    color: #a22d22;
  }

  @media (max-width: 540px) {
    .summary {
      flex-wrap: wrap;
      gap: 6px;
    }

    .counts {
      order: 1;
      width: 100%;
    }

    main {
      margin-block: 8px;
    }
  }
</style>
