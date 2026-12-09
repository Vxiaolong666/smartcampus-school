<template>
  <FeatureGate feature-key="academic_bind">
    <ele-page>
      <ele-card v-loading="loading">
        <el-alert
          v-if="boundInfo"
          title="已绑定教务账号"
          :description="`学工号：${boundInfo.student_id || '-'}${boundInfo.real_name ? '，姓名：' + boundInfo.real_name : ''}${boundInfo.bind_time ? '，绑定时间：' + boundInfo.bind_time : ''}`"
          type="success"
          show-icon
          :closable="false"
          class="bind-alert"
        />

        <el-form
          ref="formRef"
          :model="form"
          :rules="rules"
          label-width="100px"
          @submit.prevent=""
        >
          <el-form-item label="学工号" prop="student_id">
            <el-input
              v-model="form.student_id"
              clearable
              placeholder="请输入学工号"
              :prefix-icon="UserOutlined"
            />
          </el-form-item>
          <el-form-item label="教务密码" prop="password">
            <el-input
              v-model="form.password"
              show-password
              clearable
              :placeholder="
                boundInfo ? '修改时请重新输入教务密码' : '请输入教务密码'
              "
              :prefix-icon="LockOutlined"
            />
          </el-form-item>
          <el-form-item label="真实姓名">
            <el-input
              v-model="form.real_name"
              clearable
              placeholder="可选，留空将自动获取"
            />
          </el-form-item>
          <el-form-item>
            <el-button
              v-if="!boundInfo"
              type="primary"
              :loading="submitting"
              @click="handleBind"
            >
              绑定教务账号
            </el-button>
            <template v-else>
              <el-button
                type="primary"
                :loading="submitting"
                @click="handleUpdate"
              >
                更新绑定
              </el-button>
              <el-button
                type="danger"
                plain
                :loading="submitting"
                @click="handleUnbind"
              >
                解绑教务账号
              </el-button>
            </template>
          </el-form-item>
        </el-form>
      </ele-card>
    </ele-page>
  </FeatureGate>
</template>

<script lang="ts" setup>
  import FeatureGate from '@/views/campus/user/components/FeatureGate.vue';
  import { ref, reactive, onMounted } from 'vue';
  import type { FormInstance, FormRules } from 'element-plus';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import { UserOutlined, LockOutlined } from '@/components/icons';
  import {
    getAcademic,
    bindAcademic,
    updateAcademic,
    unbindAcademic
  } from '@/api/campus/user-center';

  const formRef = ref<FormInstance | null>(null);
  const loading = ref(false);
  const submitting = ref(false);
  const boundInfo = ref<any>(null);

  const form = reactive({
    student_id: '',
    password: '',
    real_name: ''
  });

  const rules: FormRules = {
    student_id: [{ required: true, message: '请输入学工号', trigger: 'blur' }],
    password: [{ required: true, message: '请输入教务密码', trigger: 'blur' }]
  };

  async function load() {
    loading.value = true;
    try {
      const data = await getAcademic();
      boundInfo.value = data;
      if (data) {
        form.student_id = data.student_id ?? '';
        form.real_name = data.real_name ?? '';
        // 密码不回填展示，更新时需重新输入（旧 get_academic 虽返回密码亦不预填）
        form.password = '';
      }
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  async function validate() {
    return (await formRef.value?.validate?.().catch(() => false)) === true;
  }

  async function handleBind() {
    if (!(await validate())) return;
    submitting.value = true;
    try {
      await bindAcademic({ ...form });
      EleMessage.success({ message: '教务账号绑定成功', plain: true });
      form.password = '';
      await load();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      submitting.value = false;
    }
  }

  async function handleUpdate() {
    if (!(await validate())) return;
    submitting.value = true;
    try {
      await updateAcademic({ ...form });
      EleMessage.success({ message: '教务账号更新成功', plain: true });
      form.password = '';
      await load();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      submitting.value = false;
    }
  }

  async function handleUnbind() {
    try {
      await ElMessageBox.confirm(
        '确定要解绑当前教务账号吗？解绑后将无法使用成绩、课表、学籍等功能。',
        '提示',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    submitting.value = true;
    try {
      await unbindAcademic();
      EleMessage.success({ message: '解绑成功', plain: true });
      boundInfo.value = null;
      form.student_id = '';
      form.password = '';
      form.real_name = '';
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      submitting.value = false;
    }
  }

  onMounted(load);
</script>

<style lang="scss" scoped>
  .bind-alert {
    margin-bottom: 16px;
  }
</style>
