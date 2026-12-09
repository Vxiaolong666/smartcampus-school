<template>
  <FeatureGate feature-key="grade">
    <ele-page>
      <ele-card>
        <el-alert
          v-if="unbound"
          title="未绑定教务账号"
          description="请先绑定教务账号后再使用成绩查询功能。"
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

        <template v-else>
          <el-form inline @submit.prevent="">
            <el-form-item label="学期">
              <el-select
                v-model="semester"
                filterable
                placeholder="请选择学期"
                style="width: 260px"
                @change="loadGrades"
              >
                <el-option
                  v-for="s in semesters"
                  :key="String(s.semesterId)"
                  :label="s.semesterName"
                  :value="String(s.semesterId)"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="类型">
              <el-select
                v-model="type"
                style="width: 140px"
                @change="loadGrades"
              >
                <el-option label="全部成绩" value="" />
                <el-option label="首次成绩" value="0" />
                <el-option label="最好成绩" value="1" />
              </el-select>
            </el-form-item>
            <el-form-item>
              <el-button
                type="primary"
                class="ele-btn-icon"
                :icon="SearchOutlined"
                :loading="loading"
                @click="loadGrades"
              >
                查询
              </el-button>
            </el-form-item>
          </el-form>

          <div v-loading="loading">
            <el-row v-if="achievement.length" :gutter="16" class="stats-row">
              <el-col :xs="24" :sm="8">
                <el-card shadow="never" class="stat-card primary">
                  <div class="stat-num">{{ grades?.pjxfjd ?? '-' }}</div>
                  <div class="stat-name">平均绩点</div>
                </el-card>
              </el-col>
              <el-col :xs="24" :sm="8">
                <el-card shadow="never" class="stat-card success">
                  <div class="stat-num">{{ grades?.yxzxf ?? '-' }}</div>
                  <div class="stat-name">已修学分</div>
                </el-card>
              </el-col>
              <el-col :xs="24" :sm="8">
                <el-card shadow="never" class="stat-card info">
                  <div class="stat-num">{{ achievement.length }}</div>
                  <div class="stat-name">课程数量</div>
                </el-card>
              </el-col>
            </el-row>

            <el-table
              v-if="achievement.length"
              :data="achievement"
              border
              stripe
            >
              <el-table-column
                prop="courseName"
                label="课程名称"
                min-width="200"
              />
              <el-table-column label="成绩" width="100" align="center">
                <template #default="{ row }">
                  <span :class="scoreClass(row.fraction)">{{
                    row.fraction ?? '-'
                  }}</span>
                </template>
              </el-table-column>
              <el-table-column
                prop="gpa"
                label="绩点"
                width="90"
                align="center"
              >
                <template #default="{ row }">{{ row.gpa ?? '-' }}</template>
              </el-table-column>
              <el-table-column
                prop="credit"
                label="学分"
                width="90"
                align="center"
              >
                <template #default="{ row }">{{ row.credit ?? '-' }}</template>
              </el-table-column>
              <el-table-column
                prop="curriculumAttributes"
                label="课程属性"
                width="130"
              >
                <template #default="{ row }">{{
                  row.curriculumAttributes ?? '-'
                }}</template>
              </el-table-column>
            </el-table>
            <el-empty v-else-if="!loading" description="该学期暂无成绩数据" />
          </div>
        </template>
      </ele-card>
    </ele-page>
  </FeatureGate>
</template>

<script lang="ts" setup>
  import FeatureGate from '@/views/campus/user/components/FeatureGate.vue';
  import { ref, computed, onMounted } from 'vue';
  import { useRouter } from 'vue-router';
  import { EleMessage } from 'ele-admin-plus';
  import { SearchOutlined } from '@/components/icons';
  import { getGrades } from '@/api/campus/user-center';

  const router = useRouter();
  const loading = ref(false);
  const unbound = ref(false);
  const semesters = ref<any[]>([]);
  const semester = ref('');
  const type = ref('');
  const grades = ref<any>(null);

  const achievement = computed<any[]>(() =>
    Array.isArray(grades.value?.achievement) ? grades.value.achievement : []
  );

  function scoreClass(score: any) {
    const n = Number(score);
    if (!Number.isFinite(n)) return '';
    if (n >= 90) return 'score-excellent';
    if (n >= 80) return 'score-good';
    if (n >= 60) return 'score-pass';
    return 'score-fail';
  }

  async function loadGrades() {
    loading.value = true;
    try {
      const data: any = await getGrades({
        semester: semester.value || undefined,
        type: type.value
      });
      unbound.value = false;
      semesters.value = Array.isArray(data?.semesters) ? data.semesters : [];
      // 后端已解析实际使用学期（含推送学期/isdqxq 回退），前端下拉与之保持一致
      semester.value = data?.semester ? String(data.semester) : semester.value;
      type.value = data?.type ?? type.value;
      grades.value = data?.grades ?? null;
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

  onMounted(loadGrades);
</script>

<style lang="scss" scoped>
  .stats-row {
    margin-bottom: 16px;
  }

  .stat-card {
    text-align: center;
  }

  .stat-num {
    font-size: 24px;
    font-weight: 700;
  }

  .stat-name {
    color: var(--el-text-color-secondary);
    font-size: 13px;
    margin-top: 4px;
  }

  .score-excellent {
    color: var(--el-color-success);
    font-weight: 700;
  }

  .score-good {
    color: var(--el-color-primary);
  }

  .score-pass {
    color: var(--el-color-warning);
  }

  .score-fail {
    color: var(--el-color-danger);
    font-weight: 700;
  }
</style>
