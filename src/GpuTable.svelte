<script>
  export let cards;
  export let sek;

  const INCOMING = 2;

  // Use text for shops without a local logo.
  const shopNames = {
    csmegastore: "CS Megastore",
    proshop: "Proshop",
    alina: "Alina",
    databyran: "Databyrån",
    ocnu: "OC.nu",
    buyn: "Buyn",
    power: "Power",
  };

  function modelName(name) {
    // Drop repeated specs from the table. The link title keeps the full product name.
    const model = name.split(/ - grafikkort - GeForce RTX 5090|, \d?x?HDMI/i)[0];
    const variant = model.replace(/\b(?:GeForce )?RTX[ ™-]*5090\b/gi, "").trim();

    return variant || name;
  }

  function formatDays(days) {
    const unit = days === 1 ? "day" : "days";
    return `(${days} ${unit})`;
  }
</script>

<table>
  <thead>
    <tr>
      <th>SEK</th>
      <th>Model</th>
      <th class="date">Restock</th>
      <th>Source</th>
    </tr>
  </thead>

  <tbody>
    {#each cards as { url, name, price, status, restockDate, restockDays, source }}
      <tr class:incoming={status === INCOMING}>
        <td>
          <strong>{sek.format(price)}</strong>

          {#if restockDate}
            <small class="mobile">{restockDate} <span>{formatDays(restockDays)}</span></small>
          {/if}
        </td>

        <td class="model">
          <a href={url} title={name}>{modelName(name)}</a>
        </td>

        <td class="date">
          {#if restockDate}
            {restockDate} <span>{formatDays(restockDays)}</span>
          {/if}
        </td>

        <td class="shop">
          <a class="source" href={url}>
            {#if shopNames[source]}
              {shopNames[source]}
            {:else}
              <img
                class={source}
                src={`image/svg/logo-${source}.svg`}
                alt={source}
              />
            {/if}

            {#if url.startsWith("https://priser.sweclockers.com/")}
              <small>via SweClockers</small>
            {/if}
          </a>
        </td>
      </tr>
    {/each}
  </tbody>
</table>

<style>
  table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-variant-numeric: tabular-nums;
  }

  th, td {
    padding: 10px 14px;
    white-space: nowrap;
  }

  th {
    background: var(--raised);
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
  }

  td {
    height: 47px;
    border-top: 1px solid var(--border);
  }

  tbody tr:hover {
    background: var(--hover);
    box-shadow: inset 3px 0 var(--stock);
  }

  tbody tr.incoming:hover {
    box-shadow: inset 3px 0 var(--incoming);
  }

  .model {
    width: 100%;
    white-space: normal;
    overflow-wrap: anywhere;
  }

  strong {
    display: inline-block;
    min-width: 72px;
    padding: 3px 7px;
    border-radius: 4px;
    color: var(--price);
    background: var(--price-bg);
    font-family: var(--numbers);
    text-align: center;
  }

  tbody tr:first-child:not(.incoming) strong {
    color: var(--best-price);
    background: var(--best-price-bg);
  }

  .incoming strong {
    color: var(--incoming-price);
    background: var(--incoming-bg);
  }

  td.date {
    min-width: 177px;
    font-size: 14px;
  }

  .date span {
    color: var(--muted);
  }

  .shop {
    min-width: 127px;
  }

  a {
    text-decoration: none;
    color: var(--link);
  }

  a:hover {
    color: var(--accent);
    text-decoration: underline;
    text-underline-offset: 3px;
  }

  .source {
    color: inherit;
    font-weight: 600;
  }

  small {
    display: block;
    font-weight: normal;
    font-size: 12px;
    line-height: 18px;
    color: var(--muted);
    margin-top: 3px;
  }

  img {
    display: block;
    max-height: 18px;
    max-width: 76px;
  }

  /* These logos have dark lettering on a transparent background. */
  .inet, .komplett, .multitech, .elgiganten, .compliq {
    background: #fbfbfb;
    border-radius: 3px;
    padding: 2px 4px;
    max-height: 21px;
    max-width: 81px;
  }

  .pricerunner {
    filter: brightness(1.65);
  }

  .prisjakt {
    background: #00addb;
    border-radius: 3px;
  }

  .mobile {
    display: none;
  }

  @media (max-width: 760px) {
    th, td {
      padding-inline: 9px;
    }

    td.date {
      min-width: 164px;
    }

    .shop {
      min-width: 113px;
    }
  }

  /* On small screens the restock date sits below the price. */
  @media (max-width: 660px) {
    .date {
      display: none;
    }

    .mobile, .mobile span {
      display: block;
    }

    .model {
      font-size: 14px;
    }

    th {
      height: 40px;
    }

    strong {
      min-width: 74px;
      line-height: 21px;
    }
  }

  @media (max-width: 540px) {
    th, td {
      padding-inline: 6px;
    }

    .model {
      font-size: 13px;
    }

    .shop {
      min-width: 0;
    }

    .shop img {
      max-width: 72px;
    }

    .source {
      font-size: 0.8rem;
    }

    .shop small {
      white-space: normal;
      max-width: 80px;
      font-size: 11px;
    }

    strong {
      min-width: 65px;
      font-size: 14px;
      line-height: 20px;
      padding: 3px 4px;
    }
  }
</style>
