<template>
  <div>
    <CampusCrud
      :columns="columns"
      :search-fields="searchFields"
      :fetch-list="fetchList"
    >
      <template #row-extra="{ row }">
        <el-button link type="primary" @click="openDetail(row)">查看</el-button>
      </template>
    </CampusCrud>

    <ele-modal
      v-model="detailVisible"
      title="公告详情"
      width="720px"
      append-to-body
      :responsive="true"
      :body-style="{ maxHeight: '70vh', overflowY: 'auto' }"
    >
      <div v-loading="detailLoading">
        <template v-if="detail">
          <h3 class="detail-title">
            <el-tag
              v-if="Number(detail.is_top) === 1"
              type="danger"
              size="small"
            >
              置顶
            </el-tag>
            {{ detail.title }}
          </h3>
          <div class="detail-meta">
            <span v-if="detail.author">作者：{{ detail.author }}</span>
            <span>发布时间：{{ detail.create_time }}</span>
            <span>浏览量：{{ detail.view_count ?? 0 }}</span>
          </div>
          <el-image
            v-if="detailImage"
            :src="detailImage"
            fit="cover"
            class="detail-image"
          />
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
  import { ref, computed } from 'vue';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type { CampusColumn, CampusSearchField } from '@/api/campus/model';
  import {
    getAnnouncementPage,
    getAnnouncementDetail
  } from '@/api/campus/user-center';

  const columns: CampusColumn[] = [
    {
      prop: 'title',
      label: '标题',
      minWidth: 240,
      formatter: (row: any) =>
        `${Number(row.is_top) === 1 ? '置顶 · ' : ''}${row.title ?? ''}`
    },
    { prop: 'author', label: '作者', width: 130 },
    { prop: 'create_time', label: '发布时间', width: 170 },
    { prop: 'view_count', label: '浏览量', width: 100, align: 'center' }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'keyword', placeholder: '公告标题关键词' }
  ];

  function fetchList(params: Record<string, any>) {
    return getAnnouncementPage(params);
  }

  const detailVisible = ref(false);
  const detailLoading = ref(false);
  const detail = ref<any>(null);

  const detailImage = computed(() => {
    if (!detail.value) return '';
    const img = detail.value.image || detail.value.thumbnail || '';
    if (!img || /^https?:\/\//i.test(img) || img.startsWith('/php')) {
      return img;
    }
    return img.startsWith('/') ? `/php${img}` : img;
  });

  async function openDetail(row: any) {
    detailVisible.value = true;
    detail.value = null;
    detailLoading.value = true;
    try {
      detail.value = await getAnnouncementDetail(row.id);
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
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    color: var(--el-text-color-secondary);
    font-size: 13px;
    margin-bottom: 16px;
  }

  .detail-image {
    width: 100%;
    max-height: 320px;
    border-radius: 8px;
    margin-bottom: 16px;
  }

  .detail-content {
    white-space: pre-wrap;
    word-break: break-word;
    line-height: 1.8;
  }
</style>
