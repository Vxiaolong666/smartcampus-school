<template>
  <ele-page>
    <ele-card>
      <div v-loading="loading">
        <div class="cron-toolbar">
          <span class="cron-title">定时任务配置</span>
          <el-button size="small" :loading="loading" @click="loadInfo">
            刷新
          </el-button>
        </div>

        <template v-for="group in groups" :key="group.name">
          <h4 class="cron-group-title">{{ group.name }}</h4>
          <el-table :data="group.tasks" border stripe>
            <el-table-column prop="title" label="任务" min-width="170" />
            <el-table-column prop="frequency" label="频率" min-width="210" />
            <el-table-column label="CLI 命令" min-width="300">
              <template #default="{ row }">
                <code class="cron-cli">{{ row.cli }}</code>
                <el-button
                  link
                  type="primary"
                  size="small"
                  @click="copyText(row.cli)"
                >
                  复制
                </el-button>
              </template>
            </el-table-column>
            <el-table-column label="URL 测试" width="120" align="center">
              <template #default="{ row }">
                <el-link
                  :href="row.url"
                  target="_blank"
                  type="primary"
                  underline="never"
                >
                  打开调试
                </el-link>
              </template>
            </el-table-column>
          </el-table>
        </template>

        <el-alert
          v-if="notes.length"
          type="info"
          :closable="false"
          show-icon
          style="margin-top: 20px"
        >
          <template #title>
            <div v-for="(note, i) in notes" :key="i">· {{ note }}</div>
          </template>
        </el-alert>

        <h4 v-if="baotaSteps.length" class="cron-group-title">
          宝塔计划任务配置步骤
        </h4>
        <ol v-if="baotaSteps.length" class="cron-steps">
          <li v-for="(step, i) in baotaSteps" :key="i">{{ step }}</li>
        </ol>
      </div>
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref, computed, onMounted } from 'vue';
  import { EleMessage } from 'ele-admin-plus';
  import { getCronInfo } from '@/api/campus/admin-config';

  const loading = ref(false);
  const tasks = ref<any[]>([]);
  const notes = ref<string[]>([]);
  const baotaSteps = ref<string[]>([]);

  const groups = computed(() => {
    const map = new Map<string, any[]>();
    tasks.value.forEach((t: any) => {
      const name = t.group ?? '其他任务';
      if (!map.has(name)) {
        map.set(name, []);
      }
      map.get(name)?.push(t);
    });
    return Array.from(map.entries()).map(([name, list]) => ({
      name,
      tasks: list
    }));
  });

  async function loadInfo() {
    loading.value = true;
    try {
      const d: any = await getCronInfo();
      tasks.value = Array.isArray(d?.tasks) ? d.tasks : [];
      notes.value = Array.isArray(d?.notes) ? d.notes : [];
      baotaSteps.value = Array.isArray(d?.baotaSteps) ? d.baotaSteps : [];
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  async function copyText(text: string) {
    try {
      await navigator.clipboard.writeText(text);
      EleMessage.success({ message: '已复制', plain: true });
    } catch {
      EleMessage.error({ message: '复制失败，请手动选中复制', plain: true });
    }
  }

  onMounted(loadInfo);
</script>

<style lang="scss" scoped>
  .cron-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
  }

  .cron-title {
    font-size: 16px;
    font-weight: 600;
  }

  .cron-group-title {
    margin: 20px 0 10px;
    font-size: 15px;
    font-weight: 600;
  }

  .cron-cli {
    font-family: monospace;
    font-size: 12px;
    word-break: break-all;
  }

  .cron-steps {
    margin: 0;
    padding-left: 20px;
    line-height: 1.9;
  }
</style>
