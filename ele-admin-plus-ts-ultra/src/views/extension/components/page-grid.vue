<!-- 瀑布流布局 -->
<template>
  <div class="demo-card-grid">
    <slot></slot>
  </div>
</template>

<style lang="scss">
  .demo-card-grid {
    column-count: 2;
    column-gap: 16px;

    & > .ele-card {
      break-inside: avoid;
    }
  }

  @media screen and (max-width: 1200px) {
    .demo-card-grid {
      display: flex !important;
      flex-direction: column !important;
    }
  }
</style>
