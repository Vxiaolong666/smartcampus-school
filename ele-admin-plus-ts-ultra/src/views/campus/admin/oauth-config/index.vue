<template>
  <div>
    <ele-page>
      <ele-card>
        <div v-loading="loading">
          <el-form label-width="140px" @submit.prevent="">
            <el-form-item label="功能开关">
              <el-switch
                v-model="form.enable"
                :active-value="1"
                :inactive-value="0"
              />
              <span class="field-tip">开启后三端登录页展示第三方登录入口</span>
            </el-form-item>
            <el-form-item label="AppID">
              <el-input
                v-model="form.appid"
                clearable
                placeholder="第三方应用 AppID"
              />
            </el-form-item>
            <el-form-item label="AppKey">
              <el-input
                v-model="form.appkey"
                show-password
                clearable
                placeholder="第三方应用 AppKey"
              />
            </el-form-item>
            <el-form-item label="回调地址">
              <el-input v-model="form.callback_url" readonly />
              <span class="field-tip"
                >需在第三方开放平台配置为授权回调域名地址</span
              >
            </el-form-item>
            <el-form-item label="启用渠道">
              <el-checkbox-group v-model="selectedChannels">
                <el-checkbox
                  v-for="meta in channelsMeta"
                  :key="meta.type"
                  :label="meta.type"
                  :value="meta.type"
                  border
                  class="channel-checkbox"
                >
                  <img
                    v-if="meta.svg && !svgFailed.has(meta.type)"
                    :src="meta.svg"
                    :alt="meta.name"
                    class="channel-icon"
                    @error="svgFailed.add(meta.type)"
                  />
                  <el-icon
                    v-else
                    :style="{ color: meta.color || '#999' }"
                    class="channel-icon"
                  >
                    <component :is="channelFallbackIcon(meta.type)" />
                  </el-icon>
                  {{ meta.name }}
                  <span class="channel-type">({{ meta.type }})</span>
                </el-checkbox>
              </el-checkbox-group>
            </el-form-item>
            <div class="form-actions">
              <el-button :loading="loading" @click="loadAll"
                >重新加载</el-button
              >
              <el-button type="primary" :loading="saving" @click="handleSave">
                保存
              </el-button>
            </div>
          </el-form>
        </div>
      </ele-card>
    </ele-page>

    <CampusCrud
      :columns="columns"
      :search-fields="searchFields"
      :fetch-list="getOauthBindingPage"
      :delete-api="(row: any) => deleteOauthBinding(row.id)"
    >
      <template #toolbar-extra="{ reload }">
        <el-button type="warning" plain @click="handleClearInvalid(reload)">
          清理无效绑定
        </el-button>
      </template>
    </CampusCrud>
  </div>
</template>

<script lang="ts" setup>
  import { ref, reactive } from 'vue';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import {
    ChatDotRound,
    Wallet,
    Promotion,
    Search,
    VideoPlay,
    Iphone,
    Connection,
    Monitor,
    User,
    ChatLineRound,
    Message,
    Link
  } from '@element-plus/icons-vue';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type { CampusColumn, CampusSearchField } from '@/api/campus/model';
  import {
    clearInvalidOauth,
    deleteOauthBinding,
    getOauthBindingPage,
    getOauthSettings,
    saveOauthConfig
  } from '@/api/campus/admin-config';

  const loading = ref(false);
  const saving = ref(false);
  const form = reactive({
    enable: 0,
    appid: '',
    appkey: '',
    callback_url: ''
  });
  const channelsMeta = ref<
    { type: string; name: string; color?: string; svg?: string }[]
  >([]);

  /** SVG 加载失败的渠道（加载失败时回退到 Element 图标） */
  const svgFailed = reactive(new Set<string>());

  /** 渠道无品牌 SVG 时的图标回退 */
  function channelFallbackIcon(type: string) {
    const icons: Record<string, any> = {
      qq: ChatDotRound,
      wx: ChatDotRound,
      wework: ChatDotRound,
      alipay: Wallet,
      sina: Promotion,
      baidu: Search,
      douyin: VideoPlay,
      huawei: Iphone,
      xiaomi: Iphone,
      google: Connection,
      microsoft: Monitor,
      facebook: User,
      twitter: ChatLineRound,
      feishu: Promotion,
      dingtalk: Message,
      gitee: Connection,
      github: Connection,
      telegram: Promotion
    };
    return icons[type] || Link;
  }
  const selectedChannels = ref<string[]>([]);
  const searchFields = ref<CampusSearchField[]>([
    {
      name: 'oauth_type',
      placeholder: '全部渠道',
      type: 'select',
      width: 160,
      options: []
    }
  ]);

  async function loadAll() {
    loading.value = true;
    try {
      const d: any = await getOauthSettings();
      form.enable = Number(d?.enable ?? 0) === 1 ? 1 : 0;
      form.appid = d?.appid ?? '';
      form.appkey = d?.appkey ?? '';
      form.callback_url = d?.callback_url ?? '';
      channelsMeta.value = Array.isArray(d?.channels_meta)
        ? d.channels_meta
        : [];
      selectedChannels.value = Array.isArray(d?.channels)
        ? [...d.channels]
        : [];
      searchFields.value = [
        {
          name: 'oauth_type',
          placeholder: '全部渠道',
          type: 'select',
          width: 160,
          options: channelsMeta.value.map((m) => ({
            label: m.name,
            value: m.type
          }))
        }
      ];
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  async function handleSave() {
    saving.value = true;
    try {
      await saveOauthConfig({
        enable: form.enable,
        appid: form.appid,
        appkey: form.appkey,
        channels: selectedChannels.value
      });
      EleMessage.success({ message: '保存成功', plain: true });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      saving.value = false;
    }
  }

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'username',
      label: '用户',
      minWidth: 140,
      formatter: (row) =>
        row.username || `用户 #${row.user_id ?? ''}（已不存在）`
    },
    { prop: 'email', label: '邮箱', minWidth: 180 },
    { prop: 'channel_name', label: '渠道', width: 120, align: 'center' },
    { prop: 'openid', label: 'OpenID', minWidth: 200 },
    {
      prop: 'user_exists',
      label: '用户状态',
      width: 100,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '正常', type: 'success' },
        '0': { label: '不存在', type: 'danger' }
      }
    },
    {
      prop: 'bind_time',
      label: '绑定时间',
      width: 170,
      formatter: (row) => row.bind_time || row.create_time || '-'
    }
  ];

  async function handleClearInvalid(reload: () => void) {
    try {
      await ElMessageBox.confirm(
        '确定要清理所有关联用户不存在的无效绑定吗？',
        '提示',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    try {
      await clearInvalidOauth();
      EleMessage.success({ message: '无效绑定已清理', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  loadAll();
</script>

<style lang="scss" scoped>
  .field-tip {
    margin-left: 12px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .channel-checkbox {
    margin: 0 10px 10px 0;
  }

  .channel-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-right: 6px;
  }

  .channel-icon {
    width: 18px;
    height: 18px;
    vertical-align: -4px;
    margin-right: 6px;
    font-size: 18px;
  }

  .channel-type {
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }

  .form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding-top: 8px;
  }
</style>
