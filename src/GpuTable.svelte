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

  function formatRestock(date, days) {
    if (!date) {
      return "";
    }

    const unit = days === 1 ? "day" : "days";
    return `${date} (${days} ${unit})`;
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
      <tr>
        <td>
          <strong class:incoming={status === INCOMING}>{sek.format(price)}</strong>

          {#if restockDate}
            <small class="mobile">{formatRestock(restockDate, restockDays)}</small>
          {/if}
        </td>

        <td class="model">
          <a href={url} title={name}>{modelName(name)}</a>
        </td>

        <td class="date">{formatRestock(restockDate, restockDays)}</td>

        <td>
          <a class="source" href={url}>
            {#if shopNames[source]}
              {shopNames[source]}
            {:else}
              <img
                class:prisjakt={source === "prisjakt"}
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
    border-bottom: 1px solid #e5e9ec;
    padding: 8px 12px;
    white-space: nowrap;
  }

  th {
    color: #516170;
  }

  tbody tr:hover {
    background: #f7fafb;
  }

  .model {
    width: 100%;
    white-space: normal;
    overflow-wrap: anywhere;
  }

  strong {
    background: #e3f3df;
    color: #285d26;
    padding: 3px 6px;
    border-radius: 4px;
  }

  .incoming {
    color: #815000;
    background: #fff0c9;
  }

  a {
    text-decoration: none;
    color: #14528e;
  }

  a:hover {
    text-decoration: underline;
  }

  .source {
    color: inherit;
    font-weight: 600;
  }

  small {
    display: block;
    font-weight: normal;
    color: #526170;
    margin-top: 3px;
  }

  img {
    max-height: 18px;
    max-width: 72px;
    vertical-align: middle;
  }

  .prisjakt {
    background: #00addb;
  }

  .mobile {
    display: none;
  }

  /* On small screens the restock date sits below the price. */
  @media (max-width: 660px) {
    .date {
      display: none;
    }

    .mobile {
      display: block;
    }

    th, td {
      padding: 8px 5px;
    }

    .source {
      font-size: 0.8rem;
    }
  }
</style>
