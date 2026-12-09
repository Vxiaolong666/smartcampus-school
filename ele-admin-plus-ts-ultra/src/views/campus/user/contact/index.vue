<template>
  <ele-page>
    <ele-card v-loading="loading">
      <el-alert
        v-if="formOpen === 0"
        title="反馈提交入口已关闭"
        description="管理员已关闭意见反馈表单，暂无法提交新的反馈，可查看下方历史反馈记录。"
        type="warning"
        show-icon
        :closable="false"
        class="top-alert"
      />

      <el-divider content-position="left">提交反馈</el-divider>
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="90px"
        @submit.prevent=""
      >
        <el-form-item label="姓名" prop="name">
          <el-input v-model="form.name" clearable placeholder="请输入姓名" />
        </el-form-item>
        <el-form-item label="手机号">
          <el-input v-model="form.phone" clearable placeholder="可选" />
        </el-form-item>
        <el-form-item label="邮箱">
          <el-input
            v-model="form.email"
            clearable
            placeholder="可选，留空将使用账号邮箱"
          />
        </el-form-item>
        <el-form-item label="主题">
          <el-input
            v-model="form.subject"
            clearable
            placeholder="可选，如：功能建议"
          />
        </el-form-item>
        <el-form-item label="反馈内容" prop="content">
          <el-input
            v-model="form.content"
            type="textarea"
            :rows="5"
            maxlength="2000"
            show-word-limit
            placeholder="请填写您的意见或遇到的问题（最多 2000 字）"
          />
        </el-form-item>
        <el-form-item v-if="formCaptcha" label="验证码" prop="captcha">
          <div class="captcha-group">
            <el-input
              v-model="form.captcha"
              clearable
              placeholder="请输入验证码"
              :prefix-icon="ProtectOutlined"
            />
            <img
              :src="captchaUrl"
              class="captcha-img"
              alt="验证码"
              @click="refreshCaptcha"
            />
          </div>
        </el-form-item>
        <el-form-item>
          <el-button
            type="primary"
            :loading="submitting"
            :disabled="formOpen === 0"
            @click="handleSubmit"
          >
            提交反馈
          </el-button>
        </el-form-item>
      </el-form>

      <el-divider content-position="left">我的反馈</el-divider>
      <el-table :data="feedbacks" border stripe v-loading="listLoading">
        <el-table-column prop="subject" label="主题" width="160">
          <template #default="{ row }">{{ row.subject || '-' }}</template>
        </el-table-column>
        <el-table-column
          prop="content"
          label="反馈内容"
          min-width="240"
          show-overflow-tooltip
        />
        <el-table-column label="状态" width="110" align="center">
          <template #default="{ row }">
            <el-tag :type="row.status === 1 ? 'success' : 'info'" size="small">
              {{ row.status_text || (row.status === 1 ? '已处理' : '待处理') }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="处理备注" min-width="160">
          <template #default="{ row }">{{ row.remark || '-' }}</template>
        </el-table-column>
        <el-table-column prop="create_time" label="提交时间" width="170" />
      </el-table>
      <el-empty
        v-if="!feedbacks.length && !listLoading"
        description="暂无反馈记录"
      />
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref, reactive, computed, onMounted } from 'vue';
  import type { FormInstance, FormRules } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import { ProtectOutlined } from '@/components/icons';
  import { submitFeedback, getMyFeedbacks } from '@/api/campus/user-center';

  const formRef = ref<FormInstance | null>(null);
  const loading = ref(false);
  const listLoading = ref(false);
  const submitting = ref(false);
  const feedbacks = ref<any[]>([]);
  const formOpen = ref(1);
  const formCaptcha = ref(1);

  const form = reactive({
    name: '',
    phone: '',
    email: '',
    subject: '',
    content: '',
    captcha: ''
  });

  const rules = computed<FormRules>(() => ({
    name: [{ required: true, message: '请输入姓名', trigger: 'blur' }],
    content: [{ required: true, message: '请填写反馈内容', trigger: 'blur' }],
    ...(formCaptcha.value
      ? {
          captcha: [
            { required: true, message: '请输入验证码', trigger: 'blur' }
          ]
        }
      : {})
  }));

  const captchaUrl = ref('/php/server-submit/captcha.php');

  function refreshCaptcha() {
    captchaUrl.value = `/php/server-submit/captcha.php?t=${Date.now()}`;
  }

  async function loadFeedbacks() {
    listLoading.value = true;
    try {
      const data: any = await getMyFeedbacks({ page: 1, size: 10 });
      feedbacks.value = Array.isArray(data?.list) ? data.list : [];
      formOpen.value = Number(data?.form_open ?? 1);
      formCaptcha.value = Number(data?.form_captcha ?? 1);
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      listLoading.value = false;
    }
  }

  async function handleSubmit() {
    const valid = await formRef.value?.validate?.().catch(() => false);
    if (!valid) {
      return;
    }
    submitting.value = true;
    try {
      await submitFeedback({ ...form });
      EleMessage.success({ message: '提交成功，我们会尽快处理', plain: true });
      form.content = '';
      form.subject = '';
      form.captcha = '';
      refreshCaptcha();
      loadFeedbacks();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
      form.captcha = '';
      refreshCaptcha();
    } finally {
      submitting.value = false;
    }
  }

  onMounted(() => {
    loading.value = true;
    loadFeedbacks().finally(() => {
      loading.value = false;
    });
  });
</script>

<style lang="scss" scoped>
  .top-alert {
    margin-bottom: 8px;
  }

  .captcha-group {
    display: flex;
    gap: 10px;
    align-items: center;
    width: 100%;

    .el-input {
      flex: 1;
    }
  }

  .captcha-img {
    width: 100px;
    height: 40px;
    cursor: pointer;
    border: 1px solid var(--el-border-color);
    border-radius: 6px;
    background: #fff;
    flex-shrink: 0;
  }
</style>
