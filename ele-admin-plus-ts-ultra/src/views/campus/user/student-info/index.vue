<template>
  <FeatureGate feature-key="student_info">
    <ele-page>
      <ele-card v-loading="loading">
        <el-alert
          v-if="unbound"
          title="未绑定教务账号"
          description="请先绑定教务账号后再查询学籍信息。"
          type="warning"
          show-icon
          :closable="false"
        >
          <template #default>
            <el-button
              type="primary"
              size="small"
              style="margin-top: 8px"
              @click="router.push('/user/academic-bind')"
            >
              立即绑定
            </el-button>
          </template>
        </el-alert>

        <template v-else-if="hasData">
          <div class="profile-header">
            <el-avatar :size="64" :icon="UserOutlined" />
            <div>
              <div class="profile-name">{{ info.xm || '-' }}</div>
              <div class="profile-tags">
                <el-tag v-if="info.xh">{{ info.xh }}</el-tag>
                <el-tag v-if="info.xy" type="info">{{ info.xy }}</el-tag>
                <el-tag v-if="info.zy" type="info">{{ info.zy }}</el-tag>
              </div>
            </div>
          </div>

          <el-descriptions
            title="基本信息"
            :column="2"
            border
            class="desc-block"
          >
            <el-descriptions-item
              v-for="field in basicFields"
              :key="field.key"
              :label="field.label"
            >
              {{ displayValue(info[field.key]) }}
            </el-descriptions-item>
          </el-descriptions>

          <el-descriptions
            title="学籍信息"
            :column="2"
            border
            class="desc-block"
          >
            <el-descriptions-item
              v-for="field in academicFields"
              :key="field.key"
              :label="field.label"
            >
              {{ displayValue(info[field.key]) }}
            </el-descriptions-item>
          </el-descriptions>

          <el-row :gutter="16">
            <el-col :xs="24" :md="12">
              <el-descriptions
                title="院系专业"
                :column="1"
                border
                class="desc-block"
              >
                <el-descriptions-item
                  v-for="field in deptFields"
                  :key="field.key"
                  :label="field.label"
                >
                  {{ displayValue(info[field.key]) }}
                </el-descriptions-item>
              </el-descriptions>
            </el-col>
            <el-col :xs="24" :md="12">
              <el-descriptions
                title="联系方式"
                :column="1"
                border
                class="desc-block"
              >
                <el-descriptions-item
                  v-for="field in contactFields"
                  :key="field.key"
                  :label="field.label"
                >
                  {{ displayValue(info[field.key]) }}
                </el-descriptions-item>
              </el-descriptions>
            </el-col>
          </el-row>

          <el-descriptions
            v-if="extraFields.length"
            title="其他信息"
            :column="2"
            border
            class="desc-block"
          >
            <el-descriptions-item
              v-for="field in extraFields"
              :key="field.key"
              :label="field.label"
            >
              {{ displayValue(info[field.key]) }}
            </el-descriptions-item>
          </el-descriptions>
        </template>

        <el-empty v-else-if="!loading" description="暂无学籍数据" />
      </ele-card>
    </ele-page>
  </FeatureGate>
</template>

<script lang="ts" setup>
  import FeatureGate from '@/views/campus/user/components/FeatureGate.vue';
  import { ref, computed, onMounted } from 'vue';
  import { useRouter } from 'vue-router';
  import { EleMessage } from 'ele-admin-plus';
  import { UserOutlined } from '@/components/icons';
  import { getStudentInfo } from '@/api/campus/user-center';

  const router = useRouter();
  const loading = ref(false);
  const unbound = ref(false);
  const info = ref<Record<string, any>>({});

  // 字段键名以教务 xsXjxx_ck 返回为准（与旧 student_info.php 的 fieldLabels 一致）
  const fieldLabels: Record<string, string> = {
    xm: '姓名',
    xh: '学号',
    xb: '性别',
    csrq: '出生日期',
    mz: '民族',
    zzmm: '政治面貌',
    xjzt: '学籍状态',
    rxrq: '入学日期',
    xz: '学制',
    nj: '年级',
    xy: '学院',
    zy: '专业',
    bj: '班级',
    pycc: '培养层次',
    xq: '校区',
    jg: '籍贯',
    sfzh: '身份证号',
    lxdh: '联系电话',
    dzxx: '电子邮箱',
    jtzz: '家庭住址',
    rxcj: '入学成绩',
    ksh: '考生号',
    dy: '导师',
    fdy: '辅导员'
  };

  const toFields = (keys: string[]) =>
    keys.map((key) => ({ key, label: fieldLabels[key] ?? key }));

  const basicFields = toFields(['xm', 'xh', 'xb', 'csrq', 'mz', 'zzmm', 'jg']);
  const academicFields = toFields(['xjzt', 'rxrq', 'xz', 'nj', 'pycc', 'xq']);
  const deptFields = toFields(['xy', 'zy', 'bj', 'dy', 'fdy']);
  const contactFields = toFields(['lxdh', 'dzxx', 'jtzz']);
  const knownKeys = new Set(Object.keys(fieldLabels));

  const hasData = computed(() => Object.keys(info.value).length > 0);

  const extraFields = computed(() =>
    Object.keys(info.value)
      .filter(
        (key) =>
          !knownKeys.has(key) &&
          info.value[key] !== null &&
          info.value[key] !== '' &&
          typeof info.value[key] !== 'object'
      )
      .map((key) => ({ key, label: key }))
  );

  function displayValue(value: any) {
    return value === null || value === undefined || value === '' ? '-' : value;
  }

  async function load() {
    loading.value = true;
    try {
      const data: any = await getStudentInfo();
      unbound.value = false;
      info.value = data && typeof data === 'object' ? data : {};
    } catch (e: any) {
      if (String(e.message || '').includes('未绑定教务账号')) {
        unbound.value = true;
      } else {
        EleMessage.error({ message: e.message, plain: true });
      }
    } finally {
      loading.value = false;
    }
  }

  onMounted(load);
</script>

<style lang="scss" scoped>
  .profile-header {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    margin-bottom: 16px;
    border: 1px solid var(--el-border-color-light);
    border-radius: 8px;
    background: var(--el-fill-color-light);
  }

  .profile-name {
    font-size: 20px;
    font-weight: 700;
  }

  .profile-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 8px;
  }

  .desc-block {
    margin-bottom: 16px;
  }
</style>
