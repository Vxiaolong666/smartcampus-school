<template>
  <ele-card bordered header="修改侧栏选中">
    <div>隐藏的菜单可以设置在打开时选中其它的菜单</div>
    <div style="margin-top: 18px; display: flex; max-width: 280px">
      <div style="flex: 1; margin-right: 12px">
        <el-input clearable v-model="menuActive" placeholder="请输入菜单地址" />
      </div>
      <div style="width: 36px">
        <el-tree-select
          :data="treeData"
          check-strictly
          default-expand-all
          placeholder="请选择菜单"
          class="ele-fluid"
          :popper-options="{ strategy: 'fixed' }"
          style="--ele-input-clear-margin: 0"
          @update:modelValue="handleMenuSelect"
        >
          <template #default="{ data }">
            <el-icon
              v-if="data.meta?.icon"
              style="margin-right: 4px; transform: translateY(-1px)"
            >
              <component :is="data.meta?.icon" />
            </el-icon>
            <span>{{ data.label }}</span>
          </template>
        </el-tree-select>
      </div>
    </div>
    <div style="margin-top: 16px">
      <el-button type="primary" @click="handleClick">设置选中</el-button>
    </div>
  </ele-card>
</template>

<script lang="ts" setup>
  import { ref, computed } from 'vue';
  import { storeToRefs } from 'pinia';
  import { mapTree } from 'ele-admin-plus';
  import { usePageTab } from '@/utils/use-page-tab';
  import { useUserStore } from '@/store/modules/user';

  const { activeMenu } = usePageTab();
  const userStore = useUserStore();
  const { menus } = storeToRefs(userStore);

  /** 菜单树下拉数据 */
  const treeData = computed(() => {
    return mapTree(menus.value, (m) => {
      return {
        ...m,
        value: m.path,
        label: m.meta?.title
      };
    });
  });

  /** 菜单地址 */
  const menuActive = ref('');

  /** 菜单下拉选中 */
  const handleMenuSelect = (path: string) => {
    menuActive.value = path;
  };

  /** 设置菜单选中 */
  const handleClick = () => {
    activeMenu(menuActive.value);
  };
</script>
