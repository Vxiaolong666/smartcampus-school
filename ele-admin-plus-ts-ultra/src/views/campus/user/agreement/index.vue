<template>
  <div>
    <CampusCrud :columns="columns" :fetch-list="fetchList">
      <template #row-extra="{ row }">
        <el-button link type="primary" @click="openDetail(row)">查看</el-button>
      </template>
    </CampusCrud>

    <ele-modal
      v-model="detailVisible"
      title="协议详情"
      width="760px"
      append-to-body
      :responsive="true"
      :body-style="{ maxHeight: '70vh', overflowY: 'auto' }"
    >
      <div v-loading="detailLoading">
        <template v-if="detail">
          <h3 class="detail-title">{{ detail.title }}</h3>
          <div class="detail-meta">
            <span>更新时间：{{ detail.updated_at || '-' }}</span>
          </div>
          <!-- 纯文本渲染：文本插值天然转义，不使用 v-html -->
          <div class="detail-content">{{ detail.content || '暂无内容' }}</div>
        </template>
      </div>
      <template #footer>
        <el-button @click="detailVisible = false">关闭</el-button>
      </template>
    </ele-modal>
  </div>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type { CampusColumn } from '@/api/campus/model';
  import {
    getAgreementList,
    getAgreementDetail
  } from '@/api/campus/user-center';

  const columns: CampusColumn[] = [
    { prop: 'title', label: '协议标题', minWidth: 220 },
    { prop: 'akey', label: '标识', width: 140 },
    { prop: 'updated_at', label: '更新时间', width: 170 }
  ];

  async function fetchList(params: Record<string, any>) {
    const all = await getAgreementList();
    const page = Number(params.page ?? 1);
    const limit = Number(params.limit ?? 20);
    const start = (page - 1) * limit;
    return { list: all.slice(start, start + limit), count: all.length };
  }

  const detailVisible = ref(false);
  const detailLoading = ref(false);
  const detail = ref<any>(null);

  async function openDetail(row: any) {
    detailVisible.value = true;
    detail.value = null;
    detailLoading.value = true;
    try {
      const akey = row.akey || row.key;
      detail.value = akey
        ? await getAgreementDetail({ akey })
        : await getAgreementDetail({ id: row.id });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
      detailVisible.value = false;
    } finally {
      detailLoading.value = false;
    }
  }
</script>

<style lang="scss" scoped>
  .detail-title {
    margin: 0 0 8px;
    font-size: 18px;
  }

  .detail-meta {
    color: var(--el-text-color-secondary);
    font-size: 13px;
    margin-bottom: 16px;
  }

  .detail-content {
    white-space: pre-wrap;
    word-break: break-word;
    line-height: 1.8;
    max-height: 60vh;
    overflow-y: auto;
  }
</style>
