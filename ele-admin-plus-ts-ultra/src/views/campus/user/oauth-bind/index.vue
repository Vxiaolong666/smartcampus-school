<template>
  <ele-page>
    <ele-card v-loading="loading">
      <el-alert
        v-if="!enabled && !loading"
        title="OAuth 功能未开启"
        description="站点尚未开启第三方账号绑定，请联系管理员在后台配置 OAuth 后再使用。"
        type="warning"
        show-icon
        :closable="false"
        class="top-alert"
      />

      <template v-if="enabled">
        <el-divider content-position="left">可绑定渠道</el-divider>
        <el-empty v-if="!channelList.length" description="暂无可用渠道" />
        <div v-else class="channel-grid">
          <el-card
            v-for="channel in channelList"
            :key="channel.type"
            shadow="hover"
            class="channel-card"
          >
            <div class="channel-row">
              <el-image
                v-if="channel.svg"
                :src="channel.svg"
                fit="contain"
                class="channel-logo"
              />
              <span class="channel-name">{{ channel.name }}</span>
            </div>
            <div class="channel-actions">
              <template v-if="bindOf(channel.type)">
                <el-tag type="success">已绑定</el-tag>
                <span class="channel-nick">
                  {{ bindOf(channel.type).nickname || '' }}
                </span>
                <el-button
                  link
                  type="danger"
                  :loading="actionType === channel.type"
                  @click="handleUnbind(channel.type)"
                >
                  解绑
                </el-button>
              </template>
              <el-button
                v-else
                type="primary"
                size="small"
                :loading="actionType === channel.type"
                @click="handleBind(channel.type)"
              >
                绑定
              </el-button>
            </div>
          </el-card>
        </div>

        <el-divider content-position="left">已绑定账号</el-divider>
        <el-empty v-if="!binds.length" description="尚未绑定任何第三方账号" />
        <el-table v-else :data="binds" border stripe>
          <el-table-column label="渠道" width="160">
            <template #default="{ row }">{{ row.name || row.type }}</template>
          </el-table-column>
          <el-table-column label="昵称" min-width="160">
            <template #default="{ row }">{{ row.nickname || '-' }}</template>
          </el-table-column>
          <el-table-column prop="create_time" label="绑定时间" width="180" />
          <el-table-column label="操作" width="100" align="center">
            <template #default="{ row }">
              <el-button
                link
                type="danger"
                :loading="actionType === row.type"
                @click="handleUnbind(row.type)"
              >
                解绑
              </el-button>
            </template>
          </el-table-column>
        </el-table>
      </template>
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref, computed, onMounted } from 'vue';
  import { EleMessage } from 'ele-admin-plus';
  import {
    getOAuthBinds,
    getOAuthUrl,
    unbindOAuth
  } from '@/api/campus/user-center';

  const loading = ref(false);
  const actionType = ref('');
  const enabled = ref(false);
  const binds = ref<any[]>([]);
  const channels = ref<Record<string, any>>({});

  const channelList = computed(() =>
    Object.entries(channels.value).map(([type, meta]: [string, any]) => ({
      type,
      name: meta?.name ?? type,
      svg: meta?.svg ?? ''
    }))
  );

  function bindOf(type: string) {
    return binds.value.find((b) => b.type === type);
  }

  async function load() {
    loading.value = true;
    try {
      const res: any = await getOAuthBinds();
      enabled.value = Number(res.enabled ?? 0) === 1;
      binds.value = Array.isArray(res.binds) ? res.binds : [];
      channels.value =
        res.channels && typeof res.channels === 'object' ? res.channels : {};
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  async function handleBind(type: string) {
    actionType.value = type;
    try {
      const url = await getOAuthUrl(type, 'bind');
      window.open(url, '_blank');
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      actionType.value = '';
    }
  }

  async function handleUnbind(type: string) {
    actionType.value = type;
    try {
      await unbindOAuth(type);
      EleMessage.success({ message: '解绑成功', plain: true });
      load();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      actionType.value = '';
    }
  }

  onMounted(load);
</script>

<style lang="scss" scoped>
  .top-alert {
    margin-bottom: 8px;
  }

  .channel-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 12px;
    margin-bottom: 8px;
  }

  .channel-row {
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .channel-logo {
    width: 28px;
    height: 28px;
  }

  .channel-name {
    font-weight: 700;
  }

  .channel-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 12px;
  }

  .channel-nick {
    color: var(--el-text-color-secondary);
    font-size: 13px;
  }
</style>
