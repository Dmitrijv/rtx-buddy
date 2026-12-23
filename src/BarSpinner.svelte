{#each Array(4) as _, i}
  <span style={`animation-delay: ${i * 0.1 - 1.2}s`}></span>
{/each}

<style>
  span {
    display: inline-block;
    vertical-align: middle;
    margin: 0 2px;
    width: 6px;
    height: 20px;
    background: var(--accent);
    animation: stretch 1.2s infinite ease-in-out;
  }

  @keyframes stretch {
    0%, 40%, 100% { transform: scaleY(0.4); }
    20% { transform: scaleY(1); }
  }
</style>
